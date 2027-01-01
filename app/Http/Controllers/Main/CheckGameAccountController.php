<?php

namespace App\Http\Controllers\Main;

use App\Actions\Main\CheckGameAccountAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Main\CheckGameAccountRequest;

class CheckGameAccountController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function check(CheckGameAccountRequest $request, CheckGameAccountAction $action)
    {
        $result = $action->handle($request->validated());

        if (! $result['status']) {
            if (($result['error_type'] ?? null) === 'service_unavailable') {
                return $this->responseWithError('Pengecekan ID game sementara tidak tersedia. Silakan coba lagi nanti.', 503);
            }

            return $this->responseWithError('Game ID invalid', 422);
        }

        return $this->responseWithSuccess($result['data']);
    }
}
