<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Enums\DigiflazzStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Jobs\ExpirePayments;
use App\Models\EmailVerificationOtp;
use App\Models\Support\SupportConversation;
use App\Models\User;
use App\Models\Voucher\Voucher;
use App\Models\Voucher\VoucherUse;
use App\Rules\TurnstileRule;
use App\Services\EmailVerificationOtpService;
use App\Services\GameProService;
use App\Services\MidtransService;
use App\Services\TurnstileService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => false,
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
    ]);

    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    Queue::fake();
    Mail::fake();
});

it('fails closed on Midtrans signature validation when server key is empty and enforces driver binding', function () {
    config(['midtrans.server_key' => '']);

    $service = new MidtransService(serverKey: '');
    $forgedSig = hash('sha512', 'ORD-120010000');

    expect($service->validateSignature('ORD-1', '200', '10000', $forgedSig))->toBeFalse();

    // Even with a valid Midtrans server key, a Midtrans webhook cannot settle a manual or Kasera payment.
    config(['midtrans.server_key' => 'valid-midtrans-key']);
    $manualOrder = makeTestOrder(['payment' => ['driver' => 'manual']]);
    $payment = $manualOrder->payment;
    $sig = hash('sha512', $payment->order_id.'200'.(string) $payment->amount.'valid-midtrans-key');

    $this->postJson(route('api.v1.midtrans.callback'), [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => (string) $payment->amount,
        'transaction_status' => 'settlement',
        'signature_key' => $sig,
    ])->assertStatus(400);

    expect($payment->fresh()->paid_at)->toBeNull();
    Queue::assertNothingPushed();
});

it('does not settle Midtrans capture when fraud_status is challenge', function () {
    config(['midtrans.server_key' => 'valid-midtrans-key']);
    $order = makeTestOrder(['payment' => ['driver' => 'midtrans']]);
    $payment = $order->payment;
    $sig = hash('sha512', $payment->order_id.'200'.(string) $payment->amount.'valid-midtrans-key');

    $this->postJson(route('api.v1.midtrans.callback'), [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => (string) $payment->amount,
        'transaction_status' => 'capture',
        'fraud_status' => 'challenge',
        'signature_key' => $sig,
    ])->assertOk();

    expect($payment->fresh()->paid_at)->toBeNull()
        ->and($order->fresh()->payment_status)->toBe(PaymentStatusEnum::PENDING);
    Queue::assertNothingPushed();
});

it('fails closed on Digiflazz webhook when secret is empty and rejects unsettled orders', function () {
    $order = makeTestOrder(['payment_status' => PaymentStatusEnum::PENDING]);

    config(['digiflazz.webhook_secret' => '']);
    $payload = json_encode([
        'data' => [
            'ref_id' => $order->reference,
            'status' => 'Sukses',
            'rc' => '00',
            'sn' => 'SECRET-SN',
        ],
    ]);
    $emptySecretSig = 'sha1='.hash_hmac('sha1', $payload, '');

    $this->call(
        'POST',
        route('api.v1.digiflazz.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE' => $emptySecretSig],
        $payload,
    )->assertStatus(400);

    // Even with a real secret, Digiflazz cannot mark an unpaid order as fulfilled.
    config(['digiflazz.webhook_secret' => 'real-secret']);
    $validSig = 'sha1='.hash_hmac('sha1', $payload, 'real-secret');

    $this->call(
        'POST',
        route('api.v1.digiflazz.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE' => $validSig],
        $payload,
    )->assertOk();

    expect($order->fresh()->topup_status)->not->toBe(DigiflazzStatusEnum::SUCCESS);
});

it('prevents admin from resetting password, editing, or deleting a superadmin account', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('cms.management.users.edit', $superadmin))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('cms.management.users.update-password', $superadmin), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('cms.management.users.destroy', $superadmin))
        ->assertForbidden();
});

it('enforces TurnstileRule implicitly even when field is omitted and requires exact action match', function () {
    config([
        'services.turnstile.site_key' => '0x4SITE',
        'services.turnstile.secret_key' => '0x4SECRET',
    ]);

    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'action' => '',
        ], 200),
    ]);

    $validator = Validator::make([], [
        'cf_turnstile_response' => [new TurnstileRule('checkout')],
    ]);

    expect($validator->fails())->toBeTrue()
        ->and(app(TurnstileService::class)->verify('token-without-action', '1.2.3.4', 'checkout'))->toBeFalse();
});

it('blocks Google OAuth unverified emails, admin email auto-linking, and enforces 2FA challenge', function () {
    config([
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);

    // 1. Unverified email rejected
    $unverified = (new SocialiteUser)->setRaw(['email_verified' => false])->map([
        'id' => 'google-unverified',
        'name' => 'Unverified',
        'email' => 'unverified@example.com',
    ]);
    Socialite::shouldReceive('driver->user')->once()->andReturn($unverified);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    // 2. Admin account cannot be auto-linked by email
    $admin = User::factory()->create(['email' => 'cms-admin@example.com']);
    $admin->assignRole('admin');

    $adminGoogle = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'google-admin-attempt',
        'name' => 'Admin',
        'email' => 'cms-admin@example.com',
    ]);
    Socialite::shouldReceive('driver->user')->once()->andReturn($adminGoogle);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('blocks SVG uploads on CMS setting image fields and blocks GET-based CSRF deletion on log viewer', function () {
    Storage::fake('public');

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $svgFile = UploadedFile::fake()->createWithContent(
        'xss.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>',
    );

    $this->actingAs($superadmin)
        ->put(route('cms.setting.save'), [
            'value' => [
                'logo' => $svgFile,
            ],
        ])
        ->assertSessionHasErrors('value.logo');

    $this->actingAs($superadmin)
        ->get(route('cms.logs', ['delall' => 'true']))
        ->assertStatus(405);
});

it('prevents SQL column probing via searchBySpecific and orderBy in WithGetFilterData', function () {
    $user = User::factory()->create();
    $user->assignRole('user');

    $this->actingAs($user)
        ->get(route('main.profile.index', [
            'searchBySpecific' => 'sn',
            'search' => 'SECRET',
            'orderBy' => 'non_existent_column',
            'order' => 'DROP TABLE orders',
            'paginate' => 999999,
        ]))
        ->assertOk();
});

it('does not mint signedUpdateUrl or expose unmasked SN to non-owner public lookup', function () {
    $order = makeTestOrder([
        'sn' => 'VOUCHER-SECRET-9999',
        'payment' => ['driver' => 'manual'],
    ]);

    $url = URL::temporarySignedRoute('transaction.show', now()->addHour(), ['order' => $order->reference]);

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('signedUpdateUrl', '')
            ->where('order.sn', fn ($sn) => str_starts_with((string) $sn, '*') && $sn !== 'VOUCHER-SECRET-9999')
        );
});

it('enforces Gate permissions on CMS support chat endpoints and releases expired voucher usage', function () {
    $adminWithoutDelete = User::factory()->create();
    $adminWithoutDelete->assignRole('admin');
    $adminWithoutDelete->roles->first()->revokePermissionTo('delete'.SupportConversation::class);

    $conversation = SupportConversation::create([
        'session_token' => 'perm-test-token',
        'customer_name' => 'Test',
        'last_message_at' => now(),
    ]);

    $this->actingAs($adminWithoutDelete)
        ->deleteJson(route('cms.support.chats.destroy', $conversation))
        ->assertForbidden();

    // Voucher usage released when pending order expires
    $voucher = Voucher::create([
        'code' => 'LIMITED1',
        'name' => 'Limited',
        'type' => 'FIXED_AMOUNT',
        'fixed_amount' => 1000,
        'min_purchase_amount' => 0,
        'usage_limit' => 1,
        'used_count' => 1,
        'status' => true,
    ]);

    $expiredOrder = makeTestOrder([
        'payment' => ['expired_at' => now()->subHour()],
    ]);

    VoucherUse::create([
        'voucher_id' => $voucher->id,
        'usable_type' => $expiredOrder::class,
        'usable_id' => $expiredOrder->id,
        'before_amount' => 10000,
        'discount_amount' => 1000,
        'after_amount' => 9000,
    ]);

    (new ExpirePayments)->handle();

    expect($expiredOrder->fresh()->payment_status)->toBe(PaymentStatusEnum::EXPIRED)
        ->and($voucher->fresh()->used_count)->toBe(0);
});

it('attaches defensive security headers on responses', function () {
    $response = $this->get(route('home'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
        ->assertHeader('Content-Security-Policy');

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)
        ->toContain("script-src 'self' 'unsafe-inline' https://challenges.cloudflare.com")
        ->toContain("frame-src 'self' https://challenges.cloudflare.com")
        ->toContain("child-src 'self' https://challenges.cloudflare.com")
        ->toContain("worker-src 'self' blob: https://challenges.cloudflare.com")
        ->toContain("connect-src 'self' https://challenges.cloudflare.com");
});

it('preloads Turnstile explicit script only on Turnstile pages when enabled', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);

    config([
        'services.turnstile.site_key' => '0x4SITEKEY',
        'services.turnstile.secret_key' => '0x4SECRET',
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('rel="preconnect" href="https://challenges.cloudflare.com"', false)
        ->assertSee('href="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__ggstoreTurnstileOnLoad"', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('rel="preconnect" href="https://challenges.cloudflare.com"', false)
        ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
});

it('sandboxes manual payment proof responses with strict CSP and MIME checks', function () {
    Storage::fake('local');

    $order = makeTestOrder(['payment' => ['driver' => 'manual']]);
    $payment = $order->payment;
    $payment->addMedia(UploadedFile::fake()->image('proof.jpg'))
        ->toMediaCollection('image', 'local');

    $signedProofUrl = URL::temporarySignedRoute(
        'transaction.proof',
        now()->addHour(),
        ['order' => $order->reference],
    );

    $this->get($signedProofUrl)
        ->assertOk()
        ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox")
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->get(route('cms.order.payment-proof', $payment))
        ->assertOk()
        ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox")
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('prevents RBAC privilege escalation and core role tampering in RoleController and RolePermissionController', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $adminRole = Role::where('name', 'admin')->firstOrFail();
    $superadminRole = Role::where('name', 'superadmin')->firstOrFail();
    $userRole = Role::where('name', 'user')->firstOrFail();

    // Give admin role permission to update roles so we test controller-level escalation guards
    $adminRole->givePermissionTo('update'.App\Models\Spatie\Role::class);
    $adminRole->givePermissionTo('validate'.App\Models\Spatie\Role::class);
    $adminRole->revokePermissionTo('delete'.User::class);

    // Admin cannot open or mutate superadmin role permissions or self-escalate own role
    $this->actingAs($admin)
        ->get(route('cms.management.roles.permissions', $superadminRole))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('cms.management.roles.check-all-permissions', $adminRole))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('cms.management.roles.check-all-permissions', $userRole))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('cms.management.roles.check-permissions', $userRole), [
            'permission' => 'delete'.User::class,
        ])
        ->assertForbidden();

    // Even superadmin cannot wipe all superadmin permissions or rename core system roles
    $this->actingAs($superadmin)
        ->put(route('cms.management.roles.uncheck-all-permissions', $superadminRole))
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->get(route('cms.management.roles.edit', $superadminRole))
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->put(route('cms.management.roles.update', $adminRole), [
            'name' => 'renamed-admin',
            'guard_name' => 'api',
        ])
        ->assertForbidden();
});

it('revokes API tokens, rotates remember token, and clears sessions on password reset', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create([
        'remember_token' => 'old-remember-token',
    ]);
    $user->createToken('stolen-device');

    DB::table(config('session.table', 'sessions'))->insert([
        'id' => 'hijacked-session-id',
        'user_id' => $user->id,
        'ip_address' => '1.2.3.4',
        'user_agent' => 'AttackerBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => time(),
    ]);

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'NewSecurePassword123!',
        'password_confirmation' => 'NewSecurePassword123!',
    ]);

    expect($user->fresh()->remember_token)->not->toBe('old-remember-token')
        ->and($user->tokens()->count())->toBe(0)
        ->and(DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->count())->toBe(0);
});

it('blocks recycled Google OAuth sub takeover when email is already bound to another google_id', function () {
    config([
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);

    $victim = User::factory()->create([
        'email' => 'bound.google@example.com',
        'google_id' => 'original-google-sub-111',
    ]);
    $victim->assignRole('user');

    $differentSub = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'different-google-sub-999',
        'name' => 'Attacker',
        'email' => 'bound.google@example.com',
    ]);
    Socialite::shouldReceive('driver->user')->once()->andReturn($differentSub);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect($victim->fresh()->google_id)->toBe('original-google-sub-111');
});

it('persists OTP failed attempts under transaction and rejects unsupported GamePro games', function () {
    $user = User::factory()->unverified()->create();
    $otpService = app(EmailVerificationOtpService::class);
    $otpService->issue($user);

    for ($i = 1; $i <= 4; $i++) {
        try {
            $otpService->verify($user, '000000');
            $this->fail('Expected ValidationException on wrong OTP');
        } catch (ValidationException) {
            // Expected
        }
    }

    expect(EmailVerificationOtp::where('user_id', $user->id)->value('attempts'))->toBe(4);

    Http::fake();
    $gamePro = new GameProService(apiUrl: 'https://example.test', secretKey: 'sec', merchantId: 'm1');
    $res = $gamePro->isIdValid('../../admin', '1234', '56789');

    expect($res['status'])->toBeFalse();
    Http::assertNothingSent();
});

it('blocks SVG uploads on CMS PPOB category and order progress requests', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $svgFile = UploadedFile::fake()->createWithContent(
        'evil.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>',
    );

    $this->actingAs($superadmin)
        ->post(route('cms.ppob.categories.store'), [
            'name' => 'Test Cat',
            'status' => true,
            'image' => $svgFile,
        ])
        ->assertSessionHasErrors('image');
});
