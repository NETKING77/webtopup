<?php

use App\Enums\SupportConversationStatusEnum;
use App\Enums\SupportMessageSenderEnum;
use App\Models\Support\SupportConversation;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => false,
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
    ]);

    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);
});

it('handles AI handover when customer escalates to CS and lets admin reply from dashboard', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Baik Kak, percakapan ini sudah diteruskan ke tim CS kami. Mohon tunggu sebentar, admin akan membalas langsung di chat ini.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    // 1. Customer clicks "Hubungkan ke CS" -> AI responds with handover and moves to waiting_cs
    $escalateResponse = $this->postJson(route('ai-support.escalate'))
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'handover',
            'conversation' => [
                'status' => SupportConversationStatusEnum::WAITING_CS->value,
                'unread_for_admin' => 1,
            ],
        ]);

    $conversationId = $escalateResponse->json('conversation.id');
    expect($conversationId)->not->toBeNull();
    Http::assertSentCount(1);

    // 2. Customer sends follow-up details while waiting for CS -> AI must NOT be called again
    $followUp = $this->postJson(route('ai-support.chat'), [
        'message' => 'Nomor transaksi saya TRX-998877, saldo belum masuk.',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'cs',
            'reply' => null,
            'conversation' => [
                'status' => SupportConversationStatusEnum::WAITING_CS->value,
                'unread_for_admin' => 2,
            ],
        ]);

    $lastCustomerMessageId = collect($followUp->json('messages'))->max('id');
    Http::assertSentCount(1);

    // 3. Admin views the inbox feed and replies from the Admin Dashboard
    $admin = User::factory()->create(['name' => 'CS Andi']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->getJson(route('cms.support.chats.feed', ['selected_id' => $conversationId]))
        ->assertOk()
        ->assertJsonPath('counts.waiting_cs', 1)
        ->assertJsonPath('selected_conversation.id', $conversationId)
        ->assertJsonPath('selected_conversation.unread_for_admin', 0);

    $this->actingAs($admin)
        ->postJson(route('cms.support.chats.reply', $conversationId), [
            'message' => 'Halo Kak, TRX-998877 sedang kami cek dan proses ya.',
        ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'conversation' => [
                'status' => SupportConversationStatusEnum::CS_ACTIVE->value,
                'assigned_admin_name' => 'CS Andi',
                'unread_for_admin' => 0,
                'unread_for_customer' => 1,
            ],
            'message' => [
                'sender_type' => SupportMessageSenderEnum::ADMIN->value,
                'sender_name' => 'CS Andi',
                'text' => 'Halo Kak, TRX-998877 sedang kami cek dan proses ya.',
            ],
        ]);

    // 4. Customer polls session and receives the CS admin reply
    $conversation = SupportConversation::findOrFail($conversationId);

    $this->withSession(['support_conversation_token' => $conversation->session_token])
        ->getJson(route('ai-support.session', ['after_id' => $lastCustomerMessageId, 'mark_read' => 1]))
        ->assertOk()
        ->assertJsonPath('conversation.status', SupportConversationStatusEnum::CS_ACTIVE->value)
        ->assertJsonPath('conversation.unread_for_customer', 0)
        ->assertJsonPath('messages.0.sender_type', SupportMessageSenderEnum::ADMIN->value)
        ->assertJsonPath('messages.0.text', 'Halo Kak, TRX-998877 sedang kami cek dan proses ya.');
});

it('offers the CS connection option via AI when customer asks for CS without auto-escalating', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Tentu Kak! Silakan tekan tombol Hubungkan ke CS di bawah agar langsung terhubung dengan admin kami.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $this->postJson(route('ai-support.chat'), [
        'message' => 'Tolong sambungkan saya ke CS admin, pesanan saya gagal',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'ai',
            'offer_cs' => true,
            'conversation' => [
                'status' => SupportConversationStatusEnum::AI->value,
            ],
        ]);

    Http::assertSentCount(1);
});

it('strips [OFFER_CS] directive from AI response and exposes offer_cs option', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Untuk pengajuan refund, silakan tekan tombol Hubungkan ke CS di bawah ya. [OFFER_CS]'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $this->postJson(route('ai-support.chat'), [
        'message' => 'Saya salah isi ID game, apakah bisa refund?',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'ai',
            'offer_cs' => true,
            'reply' => 'Untuk pengajuan refund, silakan tekan tombol Hubungkan ke CS di bawah ya.',
            'conversation' => [
                'status' => SupportConversationStatusEnum::AI->value,
            ],
        ]);
});

it('allows admin to switch conversation status between CS, AI, and closed while blocking regular users', function () {
    $conversation = SupportConversation::create([
        'session_token' => 'test-token-status-switch',
        'customer_name' => 'Budi',
        'status' => SupportConversationStatusEnum::WAITING_CS,
        'last_message_at' => now(),
    ]);

    // Regular user cannot access CMS support endpoints
    $regularUser = User::factory()->create();
    $regularUser->assignRole('user');

    $this->actingAs($regularUser)
        ->get(route('cms.support.chats.index'))
        ->assertForbidden();

    $this->actingAs($regularUser)
        ->postJson(route('cms.support.chats.reply', $conversation), ['message' => 'Halo'])
        ->assertForbidden();

    // Admin can return conversation to AI and close it
    $admin = User::factory()->create(['name' => 'CS Rina']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->patchJson(route('cms.support.chats.status', $conversation), [
            'status' => SupportConversationStatusEnum::AI->value,
        ])
        ->assertOk()
        ->assertJsonPath('conversation.status', SupportConversationStatusEnum::AI->value)
        ->assertJsonPath('message.sender_type', SupportMessageSenderEnum::SYSTEM->value);

    $this->actingAs($admin)
        ->patchJson(route('cms.support.chats.status', $conversation), [
            'status' => SupportConversationStatusEnum::CLOSED->value,
        ])
        ->assertOk()
        ->assertJsonPath('conversation.status', SupportConversationStatusEnum::CLOSED->value);

    expect($conversation->fresh()->closed_at)->not->toBeNull();
});

it('only offers the CS button when customer is stuck or AI fails, not on routine replies', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::sequence()
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Halo! Ada yang bisa saya bantu hari ini?'],
                            ],
                        ],
                    ],
                ],
            ], 200)
            ->push([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Mohon maaf atas kendalanya, silakan tekan tombol Hubungkan CS agar admin dapat memeriksa pesanan Anda.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
    ]);

    // 1. Template answer -> offer_cs must be false
    $this->postJson(route('ai-support.chat'), [
        'message' => 'Bagaimana cara top up?',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'template',
            'offer_cs' => false,
        ]);

    // 2. Normal AI reply -> offer_cs must be false
    $this->postJson(route('ai-support.chat'), [
        'message' => 'Halo tes',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'ai',
            'offer_cs' => false,
        ]);

    // 3. Customer has an order problem / stuck -> offer_cs must be true
    $this->postJson(route('ai-support.chat'), [
        'message' => 'Pesanan saya sudah dibayar tapi diamond belum masuk',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'ai',
            'offer_cs' => true,
        ]);
});

it('allows admin to save and send first and last CS reply templates with placeholder rendering', function () {
    $conversation = SupportConversation::create([
        'session_token' => 'test-token-templates',
        'customer_name' => 'Budi Santoso',
        'status' => SupportConversationStatusEnum::WAITING_CS,
        'unread_for_admin' => 1,
        'last_message_at' => now(),
    ]);

    $guestConversation = SupportConversation::create([
        'session_token' => 'test-token-guest-templates',
        'customer_name' => 'Pengunjung',
        'status' => SupportConversationStatusEnum::WAITING_CS,
        'unread_for_admin' => 1,
        'last_message_at' => now(),
    ]);

    $regularUser = User::factory()->create();
    $regularUser->assignRole('user');

    $this->actingAs($regularUser)
        ->putJson(route('cms.support.chats.templates.update'), [
            'first_reply' => 'Halo',
            'last_reply' => 'Sampai jumpa',
        ])
        ->assertForbidden();

    $this->actingAs($regularUser)
        ->postJson(route('cms.support.chats.template-reply', $conversation), [
            'type' => 'first',
        ])
        ->assertForbidden();

    $admin = User::factory()->create(['name' => 'CS Nabila']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->putJson(route('cms.support.chats.templates.update'), [
            'first_reply' => 'Halo {customer_name}, saya {admin_name} dari {app_name}. Siap membantu!',
            'last_reply' => 'Terima kasih {customer_name} sudah menghubungi {app_name}. Salam hangat dari {admin_name}.',
            'auto_send_first_reply' => false,
            'auto_send_last_reply' => false,
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('templates.first_reply', 'Halo {customer_name}, saya {admin_name} dari {app_name}. Siap membantu!')
        ->assertJsonPath('templates.last_reply', 'Terima kasih {customer_name} sudah menghubungi {app_name}. Salam hangat dari {admin_name}.')
        ->assertJsonPath('templates.auto_send_first_reply', false)
        ->assertJsonPath('templates.auto_send_last_reply', false);

    // Send first reply template to named customer
    $this->actingAs($admin)
        ->postJson(route('cms.support.chats.template-reply', $conversation), [
            'type' => 'first',
        ])
        ->assertOk()
        ->assertJsonPath('conversation.status', SupportConversationStatusEnum::CS_ACTIVE->value)
        ->assertJsonPath('conversation.assigned_admin_name', 'CS Nabila')
        ->assertJsonPath('messages.0.sender_type', SupportMessageSenderEnum::ADMIN->value)
        ->assertJsonPath('messages.0.text', 'Halo Budi Santoso, saya CS Nabila dari TopupWok. Siap membantu!');

    // Guest named "Pengunjung" should render naturally as "Kak"
    $this->actingAs($admin)
        ->postJson(route('cms.support.chats.template-reply', $guestConversation), [
            'type' => 'first',
        ])
        ->assertOk()
        ->assertJsonPath('messages.0.text', 'Halo Kak, saya CS Nabila dari TopupWok. Siap membantu!');

    // Send last reply template and close session in one action
    $this->actingAs($admin)
        ->postJson(route('cms.support.chats.template-reply', $conversation), [
            'type' => 'last',
            'close_after' => true,
        ])
        ->assertOk()
        ->assertJsonPath('conversation.status', SupportConversationStatusEnum::CLOSED->value)
        ->assertJsonPath('messages.0.sender_type', SupportMessageSenderEnum::ADMIN->value)
        ->assertJsonPath('messages.0.text', 'Terima kasih Budi Santoso sudah menghubungi TopupWok. Salam hangat dari CS Nabila.')
        ->assertJsonPath('messages.1.sender_type', SupportMessageSenderEnum::SYSTEM->value);

    expect($conversation->fresh()->closed_at)->not->toBeNull();
});

it('auto-sends first and last templates on status transition when enabled', function () {
    $conversation = SupportConversation::create([
        'session_token' => 'test-token-auto-send',
        'customer_name' => 'Siti',
        'status' => SupportConversationStatusEnum::WAITING_CS,
        'last_message_at' => now(),
    ]);

    $admin = User::factory()->create(['name' => 'CS Reza']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->putJson(route('cms.support.chats.templates.update'), [
            'first_reply' => 'Selamat datang {customer_name}, dibantu oleh {admin_name}.',
            'last_reply' => 'Sesi selesai, terima kasih {customer_name}!',
            'auto_send_first_reply' => true,
            'auto_send_last_reply' => true,
        ])
        ->assertOk();

    $this->actingAs($admin)
        ->patchJson(route('cms.support.chats.status', $conversation), [
            'status' => SupportConversationStatusEnum::CS_ACTIVE->value,
        ])
        ->assertOk()
        ->assertJsonCount(2, 'messages')
        ->assertJsonPath('messages.0.sender_type', SupportMessageSenderEnum::SYSTEM->value)
        ->assertJsonPath('messages.1.sender_type', SupportMessageSenderEnum::ADMIN->value)
        ->assertJsonPath('messages.1.text', 'Selamat datang Siti, dibantu oleh CS Reza.');

    $this->actingAs($admin)
        ->patchJson(route('cms.support.chats.status', $conversation), [
            'status' => SupportConversationStatusEnum::CLOSED->value,
        ])
        ->assertOk()
        ->assertJsonCount(2, 'messages')
        ->assertJsonPath('messages.0.sender_type', SupportMessageSenderEnum::ADMIN->value)
        ->assertJsonPath('messages.0.text', 'Sesi selesai, terima kasih Siti!')
        ->assertJsonPath('messages.1.sender_type', SupportMessageSenderEnum::SYSTEM->value);
});

it('allows admin to delete single conversation history and resets stale customer session', function () {
    $conversation = SupportConversation::create([
        'session_token' => 'test-token-single-delete',
        'customer_name' => 'Dina',
        'status' => SupportConversationStatusEnum::CLOSED,
        'last_message_at' => now(),
    ]);

    $conversation->messages()->createMany([
        [
            'sender_type' => SupportMessageSenderEnum::CUSTOMER,
            'sender_name' => 'Dina',
            'body' => 'Halo admin',
        ],
        [
            'sender_type' => SupportMessageSenderEnum::ADMIN,
            'sender_name' => 'CS Admin',
            'body' => 'Halo Dina, ada yang bisa dibantu?',
        ],
    ]);

    $regularUser = User::factory()->create();
    $regularUser->assignRole('user');

    $this->actingAs($regularUser)
        ->deleteJson(route('cms.support.chats.destroy', $conversation))
        ->assertForbidden();

    $admin = User::factory()->create(['name' => 'CS Admin']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->deleteJson(route('cms.support.chats.destroy', $conversation))
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'deleted_conversations' => 1,
            'deleted_messages' => 2,
        ]);

    $this->assertDatabaseMissing('support_conversations', ['id' => $conversation->id]);
    $this->assertDatabaseMissing('support_messages', ['conversation_id' => $conversation->id]);

    // Customer polling with deleted session token gets clean empty state
    $this->withSession(['support_conversation_token' => 'test-token-single-delete'])
        ->getJson(route('ai-support.session'))
        ->assertOk()
        ->assertJson([
            'conversation' => null,
            'messages' => [],
        ]);
});

it('allows admin to bulk purge chat history by scope to keep database lean', function () {
    $oldClosed = SupportConversation::create([
        'session_token' => 'purge-old-closed',
        'customer_name' => 'Lama Selesai',
        'status' => SupportConversationStatusEnum::CLOSED,
        'last_message_at' => now()->subDays(45),
    ]);
    $oldClosed->messages()->create([
        'sender_type' => SupportMessageSenderEnum::CUSTOMER,
        'body' => 'Pesan lama selesai',
    ]);

    $recentClosed = SupportConversation::create([
        'session_token' => 'purge-recent-closed',
        'customer_name' => 'Baru Selesai',
        'status' => SupportConversationStatusEnum::CLOSED,
        'last_message_at' => now()->subDays(2),
    ]);
    $recentClosed->messages()->create([
        'sender_type' => SupportMessageSenderEnum::CUSTOMER,
        'body' => 'Pesan baru selesai',
    ]);

    $oldAi = SupportConversation::create([
        'session_token' => 'purge-old-ai',
        'customer_name' => 'Lama AI',
        'status' => SupportConversationStatusEnum::AI,
        'last_message_at' => now()->subDays(60),
    ]);
    $oldAi->messages()->create([
        'sender_type' => SupportMessageSenderEnum::CUSTOMER,
        'body' => 'Pesan lama AI',
    ]);

    $oldWaiting = SupportConversation::create([
        'session_token' => 'purge-old-waiting',
        'customer_name' => 'Menunggu CS',
        'status' => SupportConversationStatusEnum::WAITING_CS,
        'last_message_at' => now()->subDays(40),
    ]);
    $oldWaiting->messages()->create([
        'sender_type' => SupportMessageSenderEnum::CUSTOMER,
        'body' => 'Tolong bantu',
    ]);

    $regularUser = User::factory()->create();
    $regularUser->assignRole('user');

    $this->actingAs($regularUser)
        ->deleteJson(route('cms.support.chats.purge'), ['scope' => 'closed'])
        ->assertForbidden();

    $admin = User::factory()->create(['name' => 'CS Admin']);
    $admin->assignRole('admin');

    // 1. Purge chats older than 30 days excluding active CS chats -> removes oldClosed & oldAi only
    $this->actingAs($admin)
        ->deleteJson(route('cms.support.chats.purge'), [
            'scope' => 'older_than',
            'older_than_days' => 30,
            'include_active' => false,
        ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'deleted_conversations' => 2,
            'deleted_messages' => 2,
        ]);

    $this->assertDatabaseMissing('support_conversations', ['id' => $oldClosed->id]);
    $this->assertDatabaseMissing('support_conversations', ['id' => $oldAi->id]);
    $this->assertDatabaseHas('support_conversations', ['id' => $recentClosed->id]);
    $this->assertDatabaseHas('support_conversations', ['id' => $oldWaiting->id]);

    // 2. Purge closed chats -> removes recentClosed, keeps oldWaiting
    $this->actingAs($admin)
        ->deleteJson(route('cms.support.chats.purge'), [
            'scope' => 'closed',
        ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'deleted_conversations' => 1,
            'deleted_messages' => 1,
        ]);

    $this->assertDatabaseMissing('support_conversations', ['id' => $recentClosed->id]);
    $this->assertDatabaseHas('support_conversations', ['id' => $oldWaiting->id]);

    // 3. Purge all -> clears remaining history completely
    $this->actingAs($admin)
        ->deleteJson(route('cms.support.chats.purge'), [
            'scope' => 'all',
        ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'deleted_conversations' => 1,
            'deleted_messages' => 1,
        ]);

    expect(SupportConversation::query()->count())->toBe(0);
    expect(\App\Models\Support\SupportMessage::query()->count())->toBe(0);
});

it('ensures Live Chat CS menu exists for superadmin and admin via migration without duplicating', function () {
    $migration = require database_path('migrations/2026_12_31_000000_ensure_live_chat_cs_menu_exists.php');

    // Run twice to verify idempotency
    $migration->up();
    $migration->up();

    $superadminRole = \App\Models\Spatie\Role::where('name', 'superadmin')->firstOrFail();
    $adminRole = \App\Models\Spatie\Role::where('name', 'admin')->firstOrFail();

    expect(\App\Models\Menu\Menu::where('role_id', $superadminRole->id)->where('url', '/cms/support/chats')->count())->toBe(1);
    expect(\App\Models\Menu\Menu::where('role_id', $adminRole->id)->where('url', '/cms/support/chats')->count())->toBe(1);

    $admin = User::factory()->create(['name' => 'CS Admin']);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('cms.support.chats.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('cms/support/Index')
            ->where('auth.menus.0.name', 'Live Chat CS')
            ->where('auth.menus.0.url', '/cms/support/chats')
        );
});
