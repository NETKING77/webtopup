<?php

namespace App\Http\Controllers\Cms\Support;

use App\Enums\SupportConversationStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\Support\PurgeSupportHistoryRequest;
use App\Http\Requests\Cms\Support\ReplySupportConversationRequest;
use App\Http\Requests\Cms\Support\SendSupportTemplateReplyRequest;
use App\Http\Requests\Cms\Support\UpdateSupportConversationStatusRequest;
use App\Http\Requests\Cms\Support\UpdateSupportReplyTemplatesRequest;
use App\Models\Support\SupportConversation;
use App\Models\Support\SupportMessage;
use App\Services\SupportChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SupportChatController extends Controller
{
    protected string $resource = SupportConversation::class;

    public function index(Request $request, SupportChatService $service): Response
    {
        Gate::authorize('view'.$this->resource);

        $status = $request->string('status')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;
        $selectedId = $request->integer('conversation') ?: null;

        $feed = $service->getAdminFeed($status, $search, $selectedId, autoSelectFirst: true);

        return Inertia::render('cms/support/Index', [
            'initialConversations' => $feed['conversations'],
            'initialCounts' => $feed['counts'],
            'initialSelectedConversation' => $feed['selected_conversation'],
            'initialMessages' => $feed['messages'],
            'initialTemplates' => $service->getReplyTemplates(),
        ]);
    }

    public function feed(Request $request, SupportChatService $service): JsonResponse
    {
        Gate::authorize('view'.$this->resource);

        $status = $request->string('status')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;
        $selectedId = $request->integer('selected_id') ?: null;

        return response()->json(
            $service->getAdminFeed($status, $search, $selectedId),
        );
    }

    public function show(SupportConversation $conversation, SupportChatService $service): JsonResponse
    {
        Gate::authorize('show'.$this->resource);

        if ($conversation->unread_for_admin > 0) {
            $conversation->update(['unread_for_admin' => 0]);
        }

        $conversation->load(['assignedAdmin:id,name', 'messages']);

        return response()->json([
            'conversation' => $service->serializeConversation($conversation),
            'messages' => $conversation->messages
                ->map(fn ($msg) => $service->serializeMessage($msg))
                ->values()
                ->all(),
        ]);
    }

    public function reply(
        ReplySupportConversationRequest $request,
        SupportConversation $conversation,
        SupportChatService $service,
    ): JsonResponse {
        Gate::authorize('update'.$this->resource);

        $message = $service->replyAsAdmin(
            conversation: $conversation,
            admin: $request->user(),
            body: $request->validated('message'),
        );

        return response()->json([
            'ok' => true,
            'conversation' => $service->serializeConversation($conversation->fresh(['assignedAdmin:id,name', 'latestMessage'])),
            'message' => $service->serializeMessage($message),
        ]);
    }

    public function updateStatus(
        UpdateSupportConversationStatusRequest $request,
        SupportConversation $conversation,
        SupportChatService $service,
    ): JsonResponse {
        Gate::authorize('update'.$this->resource);

        $status = SupportConversationStatusEnum::from($request->validated('status'));

        $result = $service->updateStatus(
            conversation: $conversation,
            admin: $request->user(),
            status: $status,
        );

        return response()->json([
            'ok' => true,
            'conversation' => $service->serializeConversation($conversation->fresh(['assignedAdmin:id,name', 'latestMessage'])),
            'message' => $result['system_message'] ? $service->serializeMessage($result['system_message']) : null,
            'messages' => array_map(
                fn (SupportMessage $msg) => $service->serializeMessage($msg),
                $result['messages'],
            ),
        ]);
    }

    public function updateTemplates(
        UpdateSupportReplyTemplatesRequest $request,
        SupportChatService $service,
    ): JsonResponse {
        Gate::authorize('update'.$this->resource);

        $validated = $request->validated();

        $templates = $service->saveReplyTemplates(
            firstReply: $validated['first_reply'],
            lastReply: $validated['last_reply'],
            autoSendFirstReply: (bool) ($validated['auto_send_first_reply'] ?? false),
            autoSendLastReply: (bool) ($validated['auto_send_last_reply'] ?? false),
        );

        return response()->json([
            'ok' => true,
            'templates' => $templates,
        ]);
    }

    public function sendTemplate(
        SendSupportTemplateReplyRequest $request,
        SupportConversation $conversation,
        SupportChatService $service,
    ): JsonResponse {
        Gate::authorize('update'.$this->resource);

        $validated = $request->validated();

        $messages = $service->sendTemplateReply(
            conversation: $conversation,
            admin: $request->user(),
            type: $validated['type'],
            closeAfter: (bool) ($validated['close_after'] ?? false),
        );

        $serializedMessages = array_map(
            fn (SupportMessage $msg) => $service->serializeMessage($msg),
            $messages,
        );

        return response()->json([
            'ok' => true,
            'conversation' => $service->serializeConversation($conversation->fresh(['assignedAdmin:id,name', 'latestMessage'])),
            'message' => $serializedMessages[0] ?? null,
            'messages' => $serializedMessages,
        ]);
    }

    public function destroy(
        SupportConversation $conversation,
        SupportChatService $service,
    ): JsonResponse {
        Gate::authorize('delete'.$this->resource);

        $result = $service->deleteConversation($conversation);

        return response()->json([
            'ok' => true,
            ...$result,
        ]);
    }

    public function purge(
        PurgeSupportHistoryRequest $request,
        SupportChatService $service,
    ): JsonResponse {
        Gate::authorize('delete'.$this->resource);

        $validated = $request->validated();

        $result = $service->purgeHistory(
            scope: $validated['scope'],
            olderThanDays: isset($validated['older_than_days']) ? (int) $validated['older_than_days'] : null,
            includeActive: (bool) ($validated['include_active'] ?? false),
        );

        return response()->json([
            'ok' => true,
            ...$result,
        ]);
    }
}
