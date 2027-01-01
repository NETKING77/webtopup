<?php

use App\Models\EmailVerificationOtp;
use App\Models\Setting\Setting;
use App\Models\User;
use App\Services\EmailVerificationOtpService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    Cache::forget('global:settings');

    Setting::query()->delete();
    Setting::create([
        'value' => [
            'title' => 'GGStore.Id',
            'email' => 'cs@ggstore.biz.id',
        ],
    ]);

    config([
        'inertia.ssr.enabled' => false,
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
        'services.turnstile.hostnames' => [],
    ]);
});

it('sends a 6-digit OTP verification email on registration and verifies email via OTP', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi.otp@example.com',
        'phone' => '081234567891',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('after-login', absolute: false));

    $user = User::where('email', 'budi.otp@example.com')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse();

    $this->get(route('after-login'))
        ->assertRedirect(route('verification.notice'));

    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/VerifyEmail')
            ->where('email', 'budi.otp@example.com')
        );

    $capturedCode = null;

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$capturedCode) {
        $mailMessage = $notification->toMail($user);
        $capturedCode = (string) ($mailMessage->viewData['code'] ?? '');
        $html = view($mailMessage->view, $mailMessage->viewData)->render();

        expect($mailMessage->subject)->toBe('Kode OTP Verifikasi Akun GGStore.Id')
            ->and($mailMessage->view)->toBe('mail.auth.verify-email-otp')
            ->and($capturedCode)->toMatch('/^\d{6}$/')
            ->and($html)->toContain('Hai Budi Santoso')
            ->and($html)->toContain('GGStore.Id')
            ->and($html)->toContain($capturedCode)
            ->and($html)->toContain('10 menit')
            ->and($html)->toContain('cs@ggstore.biz.id');

        return true;
    });

    $otpRecord = EmailVerificationOtp::where('user_id', $user->id)->firstOrFail();

    expect($otpRecord->code_hash)->not->toBe($capturedCode)
        ->and(Hash::check($capturedCode, $otpRecord->code_hash))->toBeTrue();

    Event::fake([Verified::class]);

    $this->post(route('verification.otp.verify'), [
        'code' => $capturedCode,
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('after-login', absolute: false).'?verified=1');

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and(EmailVerificationOtp::where('user_id', $user->id)->exists())->toBeFalse();

    $this->get(route('after-login'))
        ->assertRedirect(route('home'));
});

it('rejects invalid, expired, and brute-forced OTP codes', function () {
    $user = User::factory()->unverified()->create();
    $service = app(EmailVerificationOtpService::class);
    $validCode = $service->issue($user);
    $wrongCode = $validCode === '000000' ? '111111' : '000000';

    $this->actingAs($user)
        ->post(route('verification.otp.verify'), ['code' => '123'])
        ->assertSessionHasErrors('code');

    for ($attempt = 1; $attempt < EmailVerificationOtpService::MAX_ATTEMPTS; $attempt++) {
        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $wrongCode])
            ->assertSessionHasErrors('code');
    }

    expect(EmailVerificationOtp::where('user_id', $user->id)->value('attempts'))
        ->toBe(EmailVerificationOtpService::MAX_ATTEMPTS - 1);

    // Final failed attempt invalidates and deletes the OTP record.
    $this->actingAs($user)
        ->post(route('verification.otp.verify'), ['code' => $wrongCode])
        ->assertSessionHasErrors('code');

    expect(EmailVerificationOtp::where('user_id', $user->id)->exists())->toBeFalse()
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();

    // Expired OTP is rejected and removed.
    $expiredCode = $service->issue($user);
    $this->travel(EmailVerificationOtpService::EXPIRE_MINUTES + 1)->minutes();

    $this->actingAs($user)
        ->post(route('verification.otp.verify'), ['code' => $expiredCode])
        ->assertSessionHasErrors('code');

    expect(EmailVerificationOtp::where('user_id', $user->id)->exists())->toBeFalse()
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('replaces the previous OTP when user requests a new verification email', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    $service = app(EmailVerificationOtpService::class);
    $firstCode = $service->issue($user);

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('home'));

    $secondCode = null;

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$secondCode) {
        $mailMessage = $notification->toMail($user);
        $secondCode = (string) ($mailMessage->viewData['code'] ?? '');

        return true;
    });

    expect($secondCode)->toMatch('/^\d{6}$/');

    if ($firstCode !== $secondCode) {
        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $firstCode])
            ->assertSessionHasErrors('code');
    }

    $this->actingAs($user)
        ->post(route('verification.otp.verify'), ['code' => $secondCode])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('after-login', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('renders a localized branded password reset email using CMS settings', function () {
    Notification::fake();

    $user = User::factory()->create([
        'name' => 'Siti Rahma',
        'email' => 'siti.reset@example.com',
    ]);

    $this->post(route('password.email'), [
        'email' => $user->email,
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $mailMessage = $notification->toMail($user);
        $html = view($mailMessage->view, $mailMessage->viewData)->render();
        $expectedUrl = url(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ], false));

        expect($mailMessage->subject)->toBe('Reset Kata Sandi Akun GGStore.Id')
            ->and($mailMessage->view)->toBe('mail.auth.reset-password')
            ->and($mailMessage->viewData['resetUrl'])->toBe($expectedUrl)
            ->and($html)->toContain('Hai Siti Rahma')
            ->and($html)->toContain('GGStore.Id')
            ->and($html)->toContain('Reset Kata Sandi')
            ->and($html)->toContain('60 menit')
            ->and($html)->toContain('cs@ggstore.biz.id');

        return true;
    });
});
