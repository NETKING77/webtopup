<?php

namespace App\Http\Controllers\Api\V1\Callback;

use App\Actions\Api\V1\Callback\HandleDigiflazzCallbackAction;
use App\Http\Controllers\Controller;
use App\Traits\WithReturnResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DigiflazzController extends Controller
{
    use WithReturnResponse;

    public function callback(Request $request, HandleDigiflazzCallbackAction $action)
    {
        try {
            // Get signature and decode strictly from the signed raw body
            $signature = $request->header('X-Hub-Signature');
            $payload = $request->getContent();
            $decoded = json_decode($payload, true);
            $data = is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : [];

            $action->handle($signature, $payload, $data);
        } catch (\Throwable $e) {
            Log::error('Digiflazz Callback Error', [
                'error' => $e->getMessage(),
            ]);

            return $this->responseWithError('Invalid callback request.', 400);
        }

        return $this->responseWithSuccess('Callback received');
    }
}
