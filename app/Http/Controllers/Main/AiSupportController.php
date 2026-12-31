<?php

namespace App\Http\Controllers\Main;

use App\Http\Controllers\Controller;
use App\Http\Requests\Main\AiSupportChatRequest;
use App\Http\Requests\Main\AiSupportEscalateRequest;
use App\Services\SupportChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiSupportController extends Controller
{
    public function session(Request $request, SupportChatService $service): JsonResponse
    {
        $afterId = $request->integer('after_id') ?: null;
        $markRead = $request->boolean('mark_read');

        return response()->json(
            $service->getCustomerSessionPayload($request, $afterId, $markRead),
        );
    }

    public function chat(AiSupportChatRequest $request, SupportChatService $service): JsonResponse
    {
        $validated = $request->validated();

        $result = $service->handleCustomerMessage(
            request: $request,
            message: $validated['message'],
            fallbackHistory: $validated['history'] ?? [],
        );

        return response()->json([
            'ok' => $result['ok'],
            'reply' => $result['reply'],
            'source' => $result['source'],
            'offer_cs' => $result['offer_cs'],
            'conversation' => $result['conversation'],
            'messages' => $result['messages'],
        ], $result['ok'] ? 200 : 503);
    }

    public function escalate(AiSupportEscalateRequest $request, SupportChatService $service): JsonResponse
    {
        $validated = $request->validated();

        $result = $service->escalateToCs(
            request: $request,
            note: $validated['note'] ?? null,
        );

        return response()->json($result);
    }

    public function reset(Request $request, SupportChatService $service): JsonResponse
    {
        $service->resetCustomerSession($request);

        return response()->json([
            'ok' => true,
            'conversation' => null,
            'messages' => [],
        ]);
    }
}
