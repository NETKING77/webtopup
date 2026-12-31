<?php

namespace App\Http\Controllers\Api\V1\Callback;

use App\Actions\Api\V1\Callback\HandleKaseraCallbackAction;
use App\Http\Controllers\Controller;
use App\Traits\WithReturnResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KaseraController extends Controller
{
    use WithReturnResponse;

    public function callback(Request $request, HandleKaseraCallbackAction $action)
    {
        try {
            $signature = $request->header('Kasera-Signature-V1');
            $rawBody = $request->getContent();
            $decoded = json_decode($rawBody, true);
            $payload = is_array($decoded) ? $decoded : [];

            $action->handle($signature, $rawBody, $payload);
        } catch (\Throwable $e) {
            Log::error('Kasera Callback Error', [
                'error' => $e->getMessage(),
            ]);

            $status = in_array((int) $e->getCode(), [400, 403, 404], true) ? (int) $e->getCode() : 400;

            return $this->responseWithError('Invalid callback request.', $status);
        }

        return $this->responseWithSuccess('Callback received');
    }
}
