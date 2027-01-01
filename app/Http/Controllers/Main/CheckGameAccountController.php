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
                return $this->responseWithError(__('storefront.game_check_unavailable'), 503);
            }

            return $this->responseWithError(__('storefront.game_id_invalid'), 422);
        }

        return $this->responseWithSuccess($result['data']);
    }
}
