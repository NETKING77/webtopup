<?php

use App\Enums\PaymentStatusEnum;
use App\Jobs\SubmitOrderToProvider;
use App\Models\User;
use App\Models\Web\Faq;
use App\Services\KaseraService;
use App\Services\TurnstileService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => false,
        'payment.gateway' => 'kasera',
        'kasera.api_key' => 'kp_test_secret_key',
        'kasera.webhook_secret' => 'whsec_test_secret',
        'kasera.base_url' => 'https://pay.kasera.id/v1',
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
        'services.turnstile.hostnames' => [],
    ]);

    $this->seed(SettingSeeder::class);

    Queue::fake();
    Mail::fake();
});

it('creates qris and virtual account transactions via KaseraService', function () {
    Http::fake([
        'https://pay.kasera.id/v1/transactions' => Http::sequence()
            ->push([
                'id' => 'payreq_qris_1',
                'status' => 'pending',
                'checkout_url' => 'https://pay.kasera.id/p/qris1',
                'payment' => [
                    'type' => 'qr',
                    'qr_string' => '00020101021226QRISDATA',
                ],
                'expires_at' => '2026-12-30T10:00:00+07:00',
            ], 201)
            ->push([
                'id' => 'payreq_va_1',
                'status' => 'pending',
                'checkout_url' => 'https://pay.kasera.id/p/va1',
                'payment' => [
                    'type' => 'payment_code',
                    'payment_code' => '8808123456789012',
                ],
            ], 201),
    ]);

    $service = new KaseraService;

    $qris = $service->createTransaction(
        externalId: 'EXT-QRIS-1',
        amount: 25000,
        method: 'qris',
        description: 'Top Up ML 86 Diamonds',
        customerName: 'Budi',
        customerEmail: 'budi@example.com',
        returnUrl: 'https://ggstore.biz.id/transaction/TRX-1',
    );

    expect($qris['successful'])->toBeTrue()
        ->and($qris['transaction_id'])->toBe('payreq_qris_1')
        ->and($qris['account'])->toBe('00020101021226QRISDATA')
        ->and($qris['checkout_url'])->toBe('https://pay.kasera.id/p/qris1');

    $va = $service->createTransaction(
        externalId: 'EXT-VA-1',
        amount: 50000,
        method: 'bca',
        description: 'Top Up ML 172 Diamonds',
        customerName: 'Budi',
    );

    expect($va['successful'])->toBeTrue()
        ->and($va['account'])->toBe('8808123456789012')
        ->and($va['checkout_url'])->toBe('https://pay.kasera.id/p/va1');

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer kp_test_secret_key')
        && $request->hasHeader('Idempotency-Key', 'EXT-QRIS-1')
        && $request['payment_methods'] === ['qris']);
});

it('settles a paid order idempotently on valid Kasera webhook and rejects invalid signatures', function () {
    $order = makeTestOrder(['payment' => ['driver' => 'kasera']]);
    $payment = $order->payment;

    $body = json_encode([
        'id' => 'evt_123',
        'type' => 'payment.paid',
        'data' => [
            'payment_request_id' => 'payreq_1',
            'external_id' => $payment->order_id,
            'amount' => $payment->amount,
            'status' => 'succeeded',
        ],
    ]);

    $timestamp = time();
    $v1 = hash_hmac('sha256', $timestamp.'.'.$body, 'whsec_test_secret');
    $header = "t={$timestamp},v1={$v1}";

    // Invalid signature rejected
    $this->call(
        'POST',
        route('api.v1.kasera.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_KASERA_SIGNATURE_V1' => "t={$timestamp},v1=deadbeef"],
        $body,
    )->assertStatus(403);

    // Valid signature settles order
    $this->call(
        'POST',
        route('api.v1.kasera.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_KASERA_SIGNATURE_V1' => $header],
        $body,
    )->assertOk();

    // Duplicate webhook is idempotent
    $this->call(
        'POST',
        route('api.v1.kasera.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_KASERA_SIGNATURE_V1' => $header],
        $body,
    )->assertOk();

    expect($order->fresh()->payment_status)->toBe(PaymentStatusEnum::SETTLEMENT)
        ->and($payment->fresh()->paid_at)->not->toBeNull();

    Queue::assertPushed(SubmitOrderToProvider::class, 1);
});

it('marks order expired on Kasera payment.expired webhook', function () {
    $order = makeTestOrder(['payment' => ['driver' => 'kasera']]);
    $payment = $order->payment;

    $body = json_encode([
        'id' => 'evt_exp',
        'type' => 'payment.expired',
        'data' => [
            'external_id' => $payment->order_id,
            'status' => 'expired',
        ],
    ]);
    $timestamp = time();
    $v1 = hash_hmac('sha256', $timestamp.'.'.$body, 'whsec_test_secret');

    $this->call(
        'POST',
        route('api.v1.kasera.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_KASERA_SIGNATURE_V1' => "t={$timestamp},v1={$v1}"],
        $body,
    )->assertOk();

    expect($order->fresh()->payment_status)->toBe(PaymentStatusEnum::EXPIRED);
});

it('enforces Cloudflare Turnstile siteverify with action and hostname checks', function () {
    config([
        'services.turnstile.site_key' => '0x4SITEKEY',
        'services.turnstile.secret_key' => '0x4SECRET',
        'services.turnstile.hostnames' => ['ggstore.biz.id'],
    ]);

    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
            ->push(['success' => true, 'action' => 'login', 'hostname' => 'ggstore.biz.id'], 200)
            ->push(['success' => true, 'action' => 'login', 'hostname' => 'evil.example'], 200)
            ->push(['success' => true, 'action' => 'wrong_action', 'hostname' => 'ggstore.biz.id'], 200)
            ->push(['success' => false], 200),
    ]);

    $service = app(TurnstileService::class);

    expect($service->verify('valid-token', '1.2.3.4', 'login'))->toBeTrue()
        ->and($service->verify('bad-host', '1.2.3.4', 'login'))->toBeFalse()
        ->and($service->verify('bad-action', '1.2.3.4', 'login'))->toBeFalse()
        ->and($service->verify('rejected', '1.2.3.4', 'login'))->toBeFalse()
        ->and($service->verify('', '1.2.3.4', 'login'))->toBeFalse();
});

it('verifies Cloudflare Turnstile only once per Fortify login request even when 2FA is enabled', function () {
    config([
        'services.turnstile.site_key' => '0x4SITEKEY',
        'services.turnstile.secret_key' => '0x4SECRET',
        'services.turnstile.hostnames' => ['ggstore.biz.id'],
    ]);

    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
            ->push(['success' => true, 'action' => 'login', 'hostname' => 'ggstore.biz.id'], 200)
            ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']], 200),
    ]);

    $user = User::factory()->withoutTwoFactor()->create([
        'password' => bcrypt('SecretPass123!'),
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'SecretPass123!',
        'cf_turnstile_response' => 'single-use-login-token',
    ]);

    $response->assertRedirect();
    $this->assertAuthenticatedAs($user);
    Http::assertSentCount(1);
});

it('resolves Google OAuth redirect_uri from trusted app.url for relative config and preserves absolute URLs', function () {
    config([
        'app.url' => 'http://localhost:8000',
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => '/auth/google/callback',
    ]);

    Socialite::forgetDrivers();

    $localhostResponse = $this->get('http://localhost:8000/auth/google/redirect');
    $localhostResponse->assertRedirect();
    parse_str((string) parse_url((string) $localhostResponse->headers->get('Location'), PHP_URL_QUERY), $localhostQuery);

    expect($localhostQuery['redirect_uri'] ?? null)->toBe('http://localhost:8000/auth/google/callback');

    config([
        'app.url' => 'http://127.0.0.1:8000',
    ]);
    Socialite::forgetDrivers();

    $loopbackResponse = $this->get('http://127.0.0.1:8000/auth/google/redirect');
    $loopbackResponse->assertRedirect();
    parse_str((string) parse_url((string) $loopbackResponse->headers->get('Location'), PHP_URL_QUERY), $loopbackQuery);

    expect($loopbackQuery['redirect_uri'] ?? null)->toBe('http://127.0.0.1:8000/auth/google/callback');

    config([
        'services.google.redirect' => 'https://ggstore.biz.id/auth/google/callback',
    ]);

    Socialite::forgetDrivers();

    $productionResponse = $this->get('http://127.0.0.1:8000/auth/google/redirect');
    $productionResponse->assertRedirect();
    parse_str((string) parse_url((string) $productionResponse->headers->get('Location'), PHP_URL_QUERY), $productionQuery);

    expect($productionQuery['redirect_uri'] ?? null)->toBe('https://ggstore.biz.id/auth/google/callback');
});

it('authenticates and creates a verified user via Google OAuth callback', function () {
    $this->seed(PermissionSeeder::class);

    config([
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);

    $socialiteUser = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'google-uid-999',
        'name' => 'Andri Google',
        'email' => 'andri.google@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    $user = User::where('email', 'andri.google@example.com')->firstOrFail();

    expect($user->google_id)->toBe('google-uid-999')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->hasRole('user'))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('stores Google avatar on login and shares it in Inertia auth props', function () {
    $this->seed(PermissionSeeder::class);

    config([
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);

    $avatarUrl = 'https://lh3.googleusercontent.com/a/example-avatar=s96-c';

    $socialiteUser = (new SocialiteUser)->setRaw([
        'email_verified' => true,
        'picture' => $avatarUrl,
    ])->map([
        'id' => 'google-uid-avatar-1',
        'name' => 'Yu Chen',
        'email' => 'yuchen@example.com',
        'avatar' => $avatarUrl,
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    $user = User::where('email', 'yuchen@example.com')->firstOrFail();

    expect($user->avatar)->toBe($avatarUrl);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.name', 'Yu Chen')
            ->where('auth.user.avatar', $avatarUrl)
        );
});

it('syncs updated Google avatar for existing users and refreshes cached Inertia auth payload', function () {
    $this->seed(PermissionSeeder::class);

    config([
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);

    $oldAvatar = 'https://lh3.googleusercontent.com/a/old-avatar=s96-c';
    $newAvatar = 'https://lh3.googleusercontent.com/a/new-avatar=s96-c';

    $user = User::factory()->withoutTwoFactor()->create([
        'google_id' => 'google-uid-sync-2',
        'avatar' => $oldAvatar,
    ]);
    $user->assignRole('user');

    // Warm the cached auth payload with the old avatar first.
    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', $oldAvatar)
        );

    $this->post('/logout');

    $socialiteUser = (new SocialiteUser)->setRaw([
        'email_verified' => true,
        'picture' => $newAvatar,
    ])->map([
        'id' => 'google-uid-sync-2',
        'name' => $user->name,
        'email' => $user->email,
        'avatar' => null,
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    expect($user->fresh()->avatar)->toBe($newAvatar);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', $newAvatar)
        );
});

it('ignores non-https Google avatar URLs during OAuth callback', function () {
    $this->seed(PermissionSeeder::class);

    config([
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);

    $socialiteUser = (new SocialiteUser)->setRaw([
        'email_verified' => true,
        'picture' => 'http://insecure.example.com/avatar.png',
    ])->map([
        'id' => 'google-uid-invalid-avatar',
        'name' => 'Unsafe Avatar',
        'email' => 'unsafe.avatar@example.com',
        'avatar' => 'javascript:alert(1)',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    $user = User::where('email', 'unsafe.avatar@example.com')->firstOrFail();

    expect($user->avatar)->toBeNull();
});

it('answers predefined template questions without calling Gemini AI', function () {
    config([
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
    ]);

    Http::fake();

    $this->postJson(route('ai-support.chat'), [
        'message' => 'Bagaimana cara top up?',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'template',
        ])
        ->assertJsonPath('reply', fn (string $reply) => str_contains($reply, 'Cara top up'));

    $this->postJson(route('ai-support.chat'), [
        'message' => 'Bagaimana cara cek transaksi?',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'template',
        ])
        ->assertJsonPath('reply', fn (string $reply) => str_contains($reply, '/transaction'));

    $this->postJson(route('ai-support.chat'), [
        'message' => 'Metode pembayaran apa saja yang tersedia?',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'template',
        ])
        ->assertJsonPath('reply', fn (string $reply) => str_contains($reply, 'QRIS'));

    Http::assertNothingSent();
});

it('answers active CMS FAQ questions without calling Gemini AI', function () {
    config([
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
    ]);

    Faq::create([
        'question' => 'Berapa lama proses top up?',
        'answer' => '<p>Proses top up otomatis hanya 1-5 menit.</p>',
        'order' => 1,
        'status' => true,
    ]);

    Http::fake();

    $this->postJson(route('ai-support.chat'), [
        'message' => 'berapa lama proses top up',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'template',
            'reply' => 'Proses top up otomatis hanya 1-5 menit.',
        ]);

    Http::assertNothingSent();
});

it('responds via Gemini AI for out-of-template or contextual questions', function () {
    config([
        'services.gemini.api_key' => 'test-gemini-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
    ]);

    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => 'Internal reasoning', 'thought' => true],
                            ['text' => 'Jika server ID tidak muncul, pastikan memilih game dan region yang sesuai lalu hubungi CS WhatsApp kami.'],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $this->postJson(route('ai-support.chat'), [
        'message' => 'Bagaimana cara top up Mobile Legends jika server ID tidak muncul?',
    ])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'source' => 'ai',
            'reply' => 'Jika server ID tidak muncul, pastikan memilih game dan region yang sesuai lalu hubungi CS WhatsApp kami.',
        ]);

    Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-gemini-key'));
});

it('configures Resend mailer transport cleanly', function () {
    expect(config('mail.mailers.resend.transport'))->toBe('resend');
});
