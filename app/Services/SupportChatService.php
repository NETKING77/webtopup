<?php

namespace App\Services;

use App\Enums\SupportConversationStatusEnum;
use App\Enums\SupportMessageSenderEnum;
use App\Models\Setting\Setting;
use App\Models\Support\SupportConversation;
use App\Models\Support\SupportMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportChatService
{
    public const SESSION_TOKEN_KEY = 'support_conversation_token';

    public const SETTING_FIRST_REPLY_TEMPLATE = 'support_chat_first_reply_template';

    public const SETTING_LAST_REPLY_TEMPLATE = 'support_chat_last_reply_template';

    public const SETTING_AUTO_SEND_FIRST_REPLY = 'support_chat_auto_send_first_reply';

    public const SETTING_AUTO_SEND_LAST_REPLY = 'support_chat_auto_send_last_reply';

    public const DEFAULT_FIRST_REPLY_TEMPLATE = 'Halo {customer_name}, saya {admin_name} dari tim CS {app_name}. Ada yang bisa kami bantu hari ini? Jika terkait pesanan, boleh sertakan nomor transaksinya ya.';

    public const DEFAULT_LAST_REPLY_TEMPLATE = 'Terima kasih sudah menghubungi CS {app_name}, {customer_name}. Sesi chat ini kami tutup terlebih dahulu. Jika ada kendala lain, silakan hubungi kami kembali ya!';

    public function __construct(public GeminiSupportService $gemini) {}

    /**
     * Find the current conversation bound to the customer's session (or authenticated user).
     */
    public function findForRequest(Request $request): ?SupportConversation
    {
        $token = $request->session()->get(self::SESSION_TOKEN_KEY);
        if (is_string($token) && $token !== '') {
            $conversation = SupportConversation::query()
                ->with('assignedAdmin:id,name')
                ->where('session_token', $token)
                ->first();

            if ($conversation) {
                $user = $request->user();
                if ($conversation->user_id !== null && $user?->id !== $conversation->user_id) {
                    $request->session()->forget(self::SESSION_TOKEN_KEY);
                } else {
                    $this->syncCustomerIdentity($conversation, $user);

                    return $conversation;
                }
            } else {
                $request->session()->forget(self::SESSION_TOKEN_KEY);
            }
        }

        $user = $request->user();
        if ($user) {
            $conversation = SupportConversation::query()
                ->with('assignedAdmin:id,name')
                ->where('user_id', $user->id)
                ->where('status', '!=', SupportConversationStatusEnum::CLOSED)
                ->latest('last_message_at')
                ->first();

            if ($conversation) {
                $request->session()->put(self::SESSION_TOKEN_KEY, $conversation->session_token);

                return $conversation;
            }
        }

        return null;
    }

    /**
     * Get the current open conversation or create a new one if none exists or it was closed.
     */
    public function getOrCreateOpenConversation(Request $request): SupportConversation
    {
        $conversation = $this->findForRequest($request);

        if ($conversation && $conversation->status !== SupportConversationStatusEnum::CLOSED) {
            return $conversation;
        }

        $user = $request->user();
        $token = Str::random(48);

        $conversation = SupportConversation::create([
            'session_token' => $token,
            'user_id' => $user?->id,
            'customer_name' => $user?->name ?: 'Pengunjung',
            'customer_email' => $user?->email,
            'status' => SupportConversationStatusEnum::AI,
            'last_message_at' => now(),
        ]);

        $request->session()->put(self::SESSION_TOKEN_KEY, $token);

        return $conversation->load('assignedAdmin:id,name');
    }

    /**
     * Retrieve session state and messages for the storefront chat widget.
     *
     * @return array{conversation: array<string, mixed>|null, messages: array<int, array<string, mixed>>}
     */
    public function getCustomerSessionPayload(Request $request, ?int $afterId = null, bool $markRead = false): array
    {
        $conversation = $this->findForRequest($request);
        if (! $conversation) {
            return [
                'conversation' => null,
                'messages' => [],
            ];
        }

        if ($markRead && $conversation->unread_for_customer > 0) {
            $conversation->update(['unread_for_customer' => 0]);
        }

        $query = $conversation->messages();
        if ($afterId !== null && $afterId > 0) {
            $query->where('id', '>', $afterId);
        }

        $messages = $query->get();

        $offerCs = false;
        if ($conversation->status === SupportConversationStatusEnum::AI) {
            $recent = ($afterId === null || $afterId <= 0)
                ? $messages->sortByDesc('id')->take(2)
                : $conversation->messages()->reorder('id', 'desc')->limit(2)->get();
            $latestReply = $recent->first(fn (SupportMessage $m) => $m->sender_type === SupportMessageSenderEnum::AI);
            $latestCustomer = $recent->first(fn (SupportMessage $m) => $m->sender_type === SupportMessageSenderEnum::CUSTOMER);

            if ($latestCustomer) {
                $offerCs = $this->gemini->shouldOfferCs(
                    userMessage: $latestCustomer->body,
                    replyText: $latestReply?->body,
                    source: $latestReply ? 'ai' : 'template',
                    ok: true,
                );
            }
        }

        $freshConversation = $markRead
            ? ($conversation->fresh(['assignedAdmin:id,name']) ?? $conversation)
            : $conversation;

        return [
            'conversation' => $this->serializeConversation($freshConversation),
            'messages' => $messages->map(fn (SupportMessage $msg) => $this->serializeMessage($msg))->values()->all(),
            'offer_cs' => $offerCs,
        ];
    }

    /**
     * Reset the customer's active session token so they can start a fresh conversation.
     */
    public function resetCustomerSession(Request $request): void
    {
        $conversation = $this->findForRequest($request);
        if ($conversation && $conversation->status !== SupportConversationStatusEnum::CLOSED) {
            $conversation->update([
                'status' => SupportConversationStatusEnum::CLOSED,
                'closed_at' => now(),
            ]);
        }

        $request->session()->forget(self::SESSION_TOKEN_KEY);
    }

    /**
     * Handle an incoming message from a customer in the storefront chat widget.
     *
     * @param  array<int, array{role: string, text: string}>  $fallbackHistory
     * @return array{
     *     ok: bool,
     *     reply: ?string,
     *     source: 'template'|'ai'|'handover'|'cs'|'error',
     *     offer_cs: bool,
     *     conversation: array<string, mixed>,
     *     messages: array<int, array<string, mixed>>
     * }
     */
    public function handleCustomerMessage(Request $request, string $message, array $fallbackHistory = []): array
    {
        $trimmed = trim($message);
        $conversation = $this->getOrCreateOpenConversation($request);
        $history = $this->buildGeminiHistory($conversation, $fallbackHistory);

        $customerMessage = $this->recordMessage(
            conversation: $conversation,
            senderType: SupportMessageSenderEnum::CUSTOMER,
            body: $trimmed,
            senderId: $request->user()?->id,
            senderName: $conversation->customer_name,
        );

        // If already handed over to CS, queue for admin without triggering AI auto-replies.
        if ($conversation->status->isHumanHandled()) {
            $conversation->increment('unread_for_admin');
            $conversation->update(['last_message_at' => now()]);

            return [
                'ok' => true,
                'reply' => null,
                'source' => 'cs',
                'offer_cs' => false,
                'conversation' => $this->serializeConversation($conversation->fresh(['assignedAdmin:id,name']) ?? $conversation),
                'messages' => [$this->serializeMessage($customerMessage)],
            ];
        }

        // If customer asks to connect to CS, let AI reply and present the "Hubungkan ke CS" option button.
        if ($this->gemini->isEscalationIntent($trimmed)) {
            $offer = $this->gemini->generateCsOfferReply($trimmed, $history);

            $offerMessage = $this->recordMessage(
                conversation: $conversation,
                senderType: SupportMessageSenderEnum::AI,
                body: $offer['reply'],
                senderName: 'Asisten AI',
            );

            $conversation->update(['last_message_at' => now()]);

            return [
                'ok' => true,
                'reply' => $offerMessage->body,
                'source' => 'ai',
                'offer_cs' => true,
                'conversation' => $this->serializeConversation($conversation->fresh(['assignedAdmin:id,name']) ?? $conversation),
                'messages' => [
                    $this->serializeMessage($customerMessage),
                    $this->serializeMessage($offerMessage),
                ],
            ];
        }

        // Normal AI / Template flow.
        $result = $this->gemini->reply($trimmed, $history);
        $newMessages = [$this->serializeMessage($customerMessage)];

        if ($result['ok']) {
            $senderType = $result['source'] === 'template'
                ? SupportMessageSenderEnum::TEMPLATE
                : SupportMessageSenderEnum::AI;

            $replyMessage = $this->recordMessage(
                conversation: $conversation,
                senderType: $senderType,
                body: $result['reply'],
                senderName: 'Asisten AI',
            );

            $newMessages[] = $this->serializeMessage($replyMessage);
        }

        $conversation->update(['last_message_at' => now()]);

        return [
            'ok' => $result['ok'],
            'reply' => $result['reply'],
            'source' => $result['source'],
            'offer_cs' => $result['offer_cs'],
            'conversation' => $this->serializeConversation($conversation->fresh(['assignedAdmin:id,name']) ?? $conversation),
            'messages' => $newMessages,
        ];
    }

    /**
     * Explicitly escalate the customer's chat to a human CS agent.
     * AI replies with a handover message and moves the conversation to the CS dashboard queue.
     *
     * @return array{
     *     ok: bool,
     *     reply: ?string,
     *     source: 'handover'|'cs',
     *     conversation: array<string, mixed>,
     *     messages: array<int, array<string, mixed>>
     * }
     */
    public function escalateToCs(Request $request, ?string $note = null): array
    {
        $conversation = $this->getOrCreateOpenConversation($request);

        if ($conversation->status->isHumanHandled()) {
            return [
                'ok' => true,
                'reply' => null,
                'source' => 'cs',
                'conversation' => $this->serializeConversation($conversation->fresh(['assignedAdmin:id,name']) ?? $conversation),
                'messages' => [],
            ];
        }

        $history = $this->buildGeminiHistory($conversation);
        $promptText = filled($note) ? trim((string) $note) : 'Saya ingin terhubung dengan CS.';

        $customerMessage = $this->recordMessage(
            conversation: $conversation,
            senderType: SupportMessageSenderEnum::CUSTOMER,
            body: $promptText,
            senderId: $request->user()?->id,
            senderName: $conversation->customer_name,
        );

        $handoverMessage = $this->performHandover($conversation, $promptText, $history);

        return [
            'ok' => true,
            'reply' => $handoverMessage->body,
            'source' => 'handover',
            'conversation' => $this->serializeConversation($conversation->fresh(['assignedAdmin:id,name']) ?? $conversation),
            'messages' => [
                $this->serializeMessage($customerMessage),
                $this->serializeMessage($handoverMessage),
            ],
        ];
    }

    /**
     * Send a CS/Admin reply from the Admin Dashboard.
     */
    public function replyAsAdmin(SupportConversation $conversation, User $admin, string $body): SupportMessage
    {
        $message = $this->recordMessage(
            conversation: $conversation,
            senderType: SupportMessageSenderEnum::ADMIN,
            body: trim($body),
            senderId: $admin->id,
            senderName: $admin->name,
        );

        $conversation->update([
            'status' => SupportConversationStatusEnum::CS_ACTIVE,
            'assigned_admin_id' => $admin->id,
            'unread_for_admin' => 0,
            'unread_for_customer' => $conversation->unread_for_customer + 1,
            'last_message_at' => now(),
            'closed_at' => null,
        ]);

        return $message;
    }

    /**
     * Retrieve the configured CS opening (first) and closing (last) reply templates.
     *
     * @return array{
     *     first_reply: string,
     *     last_reply: string,
     *     auto_send_first_reply: bool,
     *     auto_send_last_reply: bool,
     *     defaults: array{first_reply: string, last_reply: string},
     *     placeholders: array<string, string>
     * }
     */
    public function getReplyTemplates(): array
    {
        $setting = getSetting();
        $setting = is_array($setting) ? $setting : [];

        $firstReply = isset($setting[self::SETTING_FIRST_REPLY_TEMPLATE])
            && is_string($setting[self::SETTING_FIRST_REPLY_TEMPLATE])
            && trim($setting[self::SETTING_FIRST_REPLY_TEMPLATE]) !== ''
            ? $setting[self::SETTING_FIRST_REPLY_TEMPLATE]
            : self::DEFAULT_FIRST_REPLY_TEMPLATE;

        $lastReply = isset($setting[self::SETTING_LAST_REPLY_TEMPLATE])
            && is_string($setting[self::SETTING_LAST_REPLY_TEMPLATE])
            && trim($setting[self::SETTING_LAST_REPLY_TEMPLATE]) !== ''
            ? $setting[self::SETTING_LAST_REPLY_TEMPLATE]
            : self::DEFAULT_LAST_REPLY_TEMPLATE;

        return [
            'first_reply' => $firstReply,
            'last_reply' => $lastReply,
            'auto_send_first_reply' => (bool) ($setting[self::SETTING_AUTO_SEND_FIRST_REPLY] ?? false),
            'auto_send_last_reply' => (bool) ($setting[self::SETTING_AUTO_SEND_LAST_REPLY] ?? false),
            'defaults' => [
                'first_reply' => self::DEFAULT_FIRST_REPLY_TEMPLATE,
                'last_reply' => self::DEFAULT_LAST_REPLY_TEMPLATE,
            ],
            'placeholders' => [
                '{customer_name}' => 'Nama pelanggan',
                '{admin_name}' => 'Nama admin CS',
                '{app_name}' => 'Nama toko',
            ],
        ];
    }

    /**
     * Persist CS opening and closing reply templates in application settings.
     *
     * @return array{
     *     first_reply: string,
     *     last_reply: string,
     *     auto_send_first_reply: bool,
     *     auto_send_last_reply: bool,
     *     defaults: array{first_reply: string, last_reply: string},
     *     placeholders: array<string, string>
     * }
     */
    public function saveReplyTemplates(
        string $firstReply,
        string $lastReply,
        bool $autoSendFirstReply = false,
        bool $autoSendLastReply = false,
    ): array {
        $payload = [
            self::SETTING_FIRST_REPLY_TEMPLATE => trim($firstReply),
            self::SETTING_LAST_REPLY_TEMPLATE => trim($lastReply),
            self::SETTING_AUTO_SEND_FIRST_REPLY => $autoSendFirstReply,
            self::SETTING_AUTO_SEND_LAST_REPLY => $autoSendLastReply,
        ];

        $setting = Setting::first();

        if (! $setting) {
            Setting::create(['value' => $payload]);
        } else {
            $setting->update([
                'value' => [
                    ...($setting->value ?? []),
                    ...$payload,
                ],
            ]);
        }

        Cache::forget('global:settings');
        if (app()->bound('request')) {
            request()->attributes->remove('_global_settings');
        }

        return $this->getReplyTemplates();
    }

    /**
     * Render dynamic template placeholders for a specific conversation and admin.
     */
    public function renderReplyTemplate(string $template, SupportConversation $conversation, User $admin): string
    {
        $rawCustomerName = trim((string) ($conversation->customer_name ?? ''));
        $customerName = ($rawCustomerName !== '' && mb_strtolower($rawCustomerName) !== 'pengunjung')
            ? $rawCustomerName
            : 'Kak';

        $adminName = trim((string) ($admin->name ?? '')) ?: 'CS Admin';
        $appName = (string) (getSetting('title') ?: config('app.name', 'GGStore.Id'));

        return trim(strtr($template, [
            '{customer_name}' => $customerName,
            '{admin_name}' => $adminName,
            '{app_name}' => $appName,
        ]));
    }

    /**
     * Send either the first (opening) or last (closing) reply template as a CS admin message.
     *
     * @return array<int, SupportMessage>
     */
    public function sendTemplateReply(
        SupportConversation $conversation,
        User $admin,
        string $type,
        bool $closeAfter = false,
    ): array {
        $templates = $this->getReplyTemplates();
        $rawTemplate = $type === 'first' ? $templates['first_reply'] : $templates['last_reply'];
        $renderedBody = $this->renderReplyTemplate($rawTemplate, $conversation, $admin);

        if ($type === 'last' && $closeAfter) {
            return DB::transaction(function () use ($conversation, $admin, $renderedBody): array {
                $replyMessage = $this->recordMessage(
                    conversation: $conversation,
                    senderType: SupportMessageSenderEnum::ADMIN,
                    body: $renderedBody,
                    senderId: $admin->id,
                    senderName: $admin->name,
                );

                $conversation->update([
                    'status' => SupportConversationStatusEnum::CLOSED,
                    'assigned_admin_id' => $conversation->assigned_admin_id ?? $admin->id,
                    'unread_for_admin' => 0,
                    'unread_for_customer' => $conversation->unread_for_customer + 2,
                    'closed_at' => now(),
                    'last_message_at' => now(),
                ]);

                $systemMessage = $this->recordMessage(
                    conversation: $conversation,
                    senderType: SupportMessageSenderEnum::SYSTEM,
                    body: 'Sesi bantuan CS telah diselesaikan. Jika masih ada pertanyaan, silakan mulai percakapan baru.',
                    senderId: $admin->id,
                    senderName: $admin->name,
                );

                return [$replyMessage, $systemMessage];
            });
        }

        return [$this->replyAsAdmin($conversation, $admin, $renderedBody)];
    }

    /**
     * Update a conversation's status from the Admin Dashboard.
     *
     * @return array{system_message: ?SupportMessage, messages: array<int, SupportMessage>}
     */
    public function updateStatus(
        SupportConversation $conversation,
        User $admin,
        SupportConversationStatusEnum $status,
    ): array {
        $templates = $this->getReplyTemplates();
        $systemMessage = null;
        $messages = [];

        if ($status === SupportConversationStatusEnum::CS_ACTIVE) {
            $conversation->update([
                'status' => SupportConversationStatusEnum::CS_ACTIVE,
                'assigned_admin_id' => $admin->id,
                'unread_for_admin' => 0,
                'closed_at' => null,
                'last_message_at' => now(),
            ]);

            $systemMessage = $this->recordMessage(
                conversation: $conversation,
                senderType: SupportMessageSenderEnum::SYSTEM,
                body: "CS {$admin->name} telah bergabung dalam percakapan.",
                senderId: $admin->id,
                senderName: $admin->name,
            );
            $messages[] = $systemMessage;
            $unreadIncrement = 1;

            if ($templates['auto_send_first_reply'] && trim($templates['first_reply']) !== '') {
                $greeting = $this->recordMessage(
                    conversation: $conversation,
                    senderType: SupportMessageSenderEnum::ADMIN,
                    body: $this->renderReplyTemplate($templates['first_reply'], $conversation, $admin),
                    senderId: $admin->id,
                    senderName: $admin->name,
                );
                $messages[] = $greeting;
                $unreadIncrement++;
            }

            $conversation->increment('unread_for_customer', $unreadIncrement);
        } elseif ($status === SupportConversationStatusEnum::AI) {
            $conversation->update([
                'status' => SupportConversationStatusEnum::AI,
                'assigned_admin_id' => null,
                'unread_for_admin' => 0,
                'closed_at' => null,
                'last_message_at' => now(),
            ]);

            $systemMessage = $this->recordMessage(
                conversation: $conversation,
                senderType: SupportMessageSenderEnum::SYSTEM,
                body: 'Percakapan dikembalikan ke asisten AI.',
                senderId: $admin->id,
                senderName: $admin->name,
            );
            $messages[] = $systemMessage;
            $conversation->increment('unread_for_customer');
        } elseif ($status === SupportConversationStatusEnum::CLOSED) {
            $unreadIncrement = 1;

            if ($templates['auto_send_last_reply'] && trim($templates['last_reply']) !== '') {
                $closing = $this->recordMessage(
                    conversation: $conversation,
                    senderType: SupportMessageSenderEnum::ADMIN,
                    body: $this->renderReplyTemplate($templates['last_reply'], $conversation, $admin),
                    senderId: $admin->id,
                    senderName: $admin->name,
                );
                $messages[] = $closing;
                $unreadIncrement++;
            }

            $conversation->update([
                'status' => SupportConversationStatusEnum::CLOSED,
                'unread_for_admin' => 0,
                'closed_at' => now(),
                'last_message_at' => now(),
            ]);

            $systemMessage = $this->recordMessage(
                conversation: $conversation,
                senderType: SupportMessageSenderEnum::SYSTEM,
                body: 'Sesi bantuan CS telah diselesaikan. Jika masih ada pertanyaan, silakan mulai percakapan baru.',
                senderId: $admin->id,
                senderName: $admin->name,
            );
            $messages[] = $systemMessage;
            $conversation->increment('unread_for_customer', $unreadIncrement);
        }

        return [
            'system_message' => $systemMessage,
            'messages' => $messages,
        ];
    }

    /**
     * Permanently delete a single conversation and all of its messages.
     *
     * @return array{deleted_conversations: int, deleted_messages: int}
     */
    public function deleteConversation(SupportConversation $conversation): array
    {
        return DB::transaction(function () use ($conversation): array {
            $deletedMessages = $conversation->messages()->delete();
            $conversation->delete();

            return [
                'deleted_conversations' => 1,
                'deleted_messages' => $deletedMessages,
            ];
        });
    }

    /**
     * Permanently delete chat history in bulk to prevent database growth.
     *
     * @return array{deleted_conversations: int, deleted_messages: int}
     */
    public function purgeHistory(string $scope, ?int $olderThanDays = null, bool $includeActive = false): array
    {
        $query = SupportConversation::query();

        if ($scope === 'closed') {
            $query->where('status', SupportConversationStatusEnum::CLOSED);
        } elseif ($scope === 'ai') {
            $query->where('status', SupportConversationStatusEnum::AI);
        } elseif ($scope === 'older_than') {
            $cutoff = now()->subDays(max(1, $olderThanDays ?? 30));

            $query->where(function ($q) use ($cutoff) {
                $q->where('last_message_at', '<', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('last_message_at')
                            ->where('created_at', '<', $cutoff);
                    });
            });

            if (! $includeActive) {
                $query->whereIn('status', [
                    SupportConversationStatusEnum::CLOSED,
                    SupportConversationStatusEnum::AI,
                ]);
            }
        }

        return DB::transaction(function () use ($query): array {
            $deletedConversations = 0;
            $deletedMessages = 0;

            $query->select('id')
                ->orderBy('id')
                ->chunkById(500, function (Collection $rows) use (&$deletedConversations, &$deletedMessages): void {
                    $ids = $rows->pluck('id')->all();

                    if ($ids === []) {
                        return;
                    }

                    $deletedMessages += SupportMessage::query()
                        ->whereIn('conversation_id', $ids)
                        ->delete();

                    $deletedConversations += SupportConversation::query()
                        ->whereIn('id', $ids)
                        ->delete();
                });

            return [
                'deleted_conversations' => $deletedConversations,
                'deleted_messages' => $deletedMessages,
            ];
        });
    }

    /**
     * Build the admin inbox feed payload (list, counts, and selected conversation messages).
     *
     * @return array{
     *     conversations: array<int, array<string, mixed>>,
     *     counts: array{all: int, waiting_cs: int, cs_active: int, ai: int, closed: int, unread: int},
     *     selected_conversation: array<string, mixed>|null,
     *     messages: array<int, array<string, mixed>>
     * }
     */
    public function getAdminFeed(
        ?string $statusFilter = null,
        ?string $search = null,
        ?int $selectedId = null,
        bool $autoSelectFirst = false,
    ): array {
        $countsRaw = SupportConversation::query()
            ->selectRaw('status, COUNT(*) as total, SUM(unread_for_admin) as unread_sum')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($row) => $row->status instanceof SupportConversationStatusEnum ? $row->status->value : (string) $row->status);

        $waitingCount = (int) ($countsRaw->get(SupportConversationStatusEnum::WAITING_CS->value)?->total ?? 0);
        $activeCount = (int) ($countsRaw->get(SupportConversationStatusEnum::CS_ACTIVE->value)?->total ?? 0);
        $aiCount = (int) ($countsRaw->get(SupportConversationStatusEnum::AI->value)?->total ?? 0);
        $closedCount = (int) ($countsRaw->get(SupportConversationStatusEnum::CLOSED->value)?->total ?? 0);
        $unreadTotal = (int) $countsRaw->sum('unread_sum');

        $query = SupportConversation::query()
            ->with(['assignedAdmin:id,name', 'latestMessage'])
            ->orderByRaw(
                'CASE status WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 ELSE 3 END',
                [
                    SupportConversationStatusEnum::WAITING_CS->value,
                    SupportConversationStatusEnum::CS_ACTIVE->value,
                    SupportConversationStatusEnum::AI->value,
                ],
            )
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($statusFilter && in_array($statusFilter, array_column(SupportConversationStatusEnum::cases(), 'value'), true)) {
            $query->where('status', $statusFilter);
        }

        if (filled($search)) {
            $term = '%'.trim((string) $search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('customer_name', 'like', $term)
                    ->orWhere('customer_email', 'like', $term)
                    ->orWhereHas('messages', fn ($mq) => $mq->where('body', 'like', $term));
            });
        }

        /** @var Collection<int, SupportConversation> $conversations */
        $conversations = $query->limit(50)->get();

        $effectiveSelectedId = $selectedId;
        if (($effectiveSelectedId === null || $effectiveSelectedId <= 0) && $autoSelectFirst && $conversations->isNotEmpty()) {
            $effectiveSelectedId = (int) $conversations->first()->id;
        }

        $selectedConversation = null;
        $messages = [];

        if ($effectiveSelectedId !== null && $effectiveSelectedId > 0) {
            $selectedConversation = $conversations->firstWhere('id', $effectiveSelectedId)
                ?? SupportConversation::query()->with('assignedAdmin:id,name')->find($effectiveSelectedId);

            if ($selectedConversation) {
                if ($selectedConversation->unread_for_admin > 0) {
                    $unreadTotal = max(0, $unreadTotal - $selectedConversation->unread_for_admin);
                    $selectedConversation->update(['unread_for_admin' => 0]);
                    $selectedConversation->unread_for_admin = 0;
                }

                $selectedConversation->load('messages');

                $messages = $selectedConversation->messages
                    ->map(fn (SupportMessage $msg) => $this->serializeMessage($msg))
                    ->values()
                    ->all();
            }
        }

        return [
            'conversations' => $conversations
                ->map(fn (SupportConversation $conv) => $this->serializeConversation($conv))
                ->values()
                ->all(),
            'counts' => [
                'all' => $waitingCount + $activeCount + $aiCount + $closedCount,
                'waiting_cs' => $waitingCount,
                'cs_active' => $activeCount,
                'ai' => $aiCount,
                'closed' => $closedCount,
                'unread' => $unreadTotal,
                'messages_total' => SupportMessage::query()->count(),
            ],
            'selected_conversation' => $selectedConversation
                ? $this->serializeConversation($selectedConversation)
                : null,
            'messages' => $messages,
        ];
    }

    /**
     * Serialize a conversation model for API/Inertia responses.
     *
     * @return array<string, mixed>
     */
    public function serializeConversation(SupportConversation $conversation): array
    {
        $latest = $conversation->relationLoaded('latestMessage')
            ? $conversation->latestMessage
            : null;

        return [
            'id' => $conversation->id,
            'customer_name' => $conversation->customer_name ?: 'Pengunjung',
            'customer_email' => $conversation->customer_email,
            'status' => $conversation->status->value,
            'status_label' => $conversation->status->label(),
            'is_human_handled' => $conversation->status->isHumanHandled(),
            'assigned_admin_id' => $conversation->assigned_admin_id,
            'assigned_admin_name' => $conversation->assignedAdmin?->name,
            'unread_for_admin' => $conversation->unread_for_admin,
            'unread_for_customer' => $conversation->unread_for_customer,
            'escalated_at' => $conversation->escalated_at?->toISOString(),
            'last_message_at' => $conversation->last_message_at?->toISOString(),
            'closed_at' => $conversation->closed_at?->toISOString(),
            'latest_message' => $latest ? [
                'body' => mb_strimwidth($latest->body, 0, 120, '...'),
                'sender_type' => $latest->sender_type->value,
                'created_at' => $latest->created_at?->toISOString(),
            ] : null,
        ];
    }

    /**
     * Serialize a message model for API/Inertia responses.
     *
     * @return array<string, mixed>
     */
    public function serializeMessage(SupportMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type->value,
            'role' => $message->sender_type === SupportMessageSenderEnum::CUSTOMER ? 'user' : 'model',
            'sender_name' => $message->sender_name,
            'text' => $message->body,
            'created_at' => $message->created_at?->toISOString(),
        ];
    }

    /**
     * Transition a conversation to waiting_cs and persist the AI handover reply.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     */
    protected function performHandover(
        SupportConversation $conversation,
        string $customerPrompt,
        array $history,
    ): SupportMessage {
        $conversation->update([
            'status' => SupportConversationStatusEnum::WAITING_CS,
            'escalated_at' => $conversation->escalated_at ?? now(),
            'unread_for_admin' => $conversation->unread_for_admin + 1,
            'last_message_at' => now(),
            'closed_at' => null,
        ]);

        $handoverReply = $this->gemini->generateHandoverReply($customerPrompt, $history);

        return $this->recordMessage(
            conversation: $conversation,
            senderType: SupportMessageSenderEnum::AI,
            body: $handoverReply,
            senderName: 'Asisten AI',
        );
    }

    protected function recordMessage(
        SupportConversation $conversation,
        SupportMessageSenderEnum $senderType,
        string $body,
        ?int $senderId = null,
        ?string $senderName = null,
    ): SupportMessage {
        return $conversation->messages()->create([
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'sender_name' => $senderName,
            'body' => $body,
        ]);
    }

    protected function syncCustomerIdentity(SupportConversation $conversation, ?User $user): void
    {
        if (! $user) {
            return;
        }

        $updates = [];
        if ($conversation->user_id === null) {
            $updates['user_id'] = $user->id;
        }
        if ($conversation->customer_name === null || $conversation->customer_name === 'Pengunjung') {
            $updates['customer_name'] = $user->name;
        }
        if ($conversation->customer_email === null) {
            $updates['customer_email'] = $user->email;
        }

        if ($updates !== []) {
            $conversation->update($updates);
        }
    }

    /**
     * Build Gemini-compatible history strictly from server-stored DB messages.
     * Client-supplied fallback history is never trusted to prevent prompt injection.
     *
     * @param  array<int, array{role: string, text: string}>  $fallbackHistory
     * @return array<int, array{role: string, text: string}>
     */
    protected function buildGeminiHistory(SupportConversation $conversation, array $fallbackHistory = []): array
    {
        $stored = $conversation->messages()
            ->whereIn('sender_type', [
                SupportMessageSenderEnum::CUSTOMER->value,
                SupportMessageSenderEnum::TEMPLATE->value,
                SupportMessageSenderEnum::AI->value,
                SupportMessageSenderEnum::ADMIN->value,
            ])
            ->reorder('id', 'desc')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        if ($stored->isEmpty()) {
            return [];
        }

        return $stored->map(fn (SupportMessage $msg) => [
            'role' => $msg->sender_type === SupportMessageSenderEnum::CUSTOMER ? 'user' : 'model',
            'text' => $msg->body,
        ])->all();
    }
}
