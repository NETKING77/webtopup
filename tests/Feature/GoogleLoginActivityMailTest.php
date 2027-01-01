<?php

use App\Mail\GoogleLoginActivity;
use App\Models\Setting\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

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
        'app.timezone_display' => 'Asia/Jakarta',
        'services.google.client_id' => 'test-google-id',
        'services.google.client_secret' => 'test-google-secret',
        'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

it('queues a login activity notification email with parsed metadata after Google login', function () {
    Mail::fake();
    Carbon::setTestNow(Carbon::create(2027, 1, 1, 4, 17, 12, 'UTC'));

    $socialiteUser = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'google-uid-notif-1',
        'name' => 'Andri Google',
        'email' => 'andri.notif@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->withServerVariables(['REMOTE_ADDR' => '204.51.38.229'])
        ->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'CF-IPCountry' => 'ID',
            'Accept-Language' => 'id-ID,id;q=0.9',
        ])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    Mail::assertQueued(GoogleLoginActivity::class, function (GoogleLoginActivity $mail) {
        expect($mail->hasTo('andri.notif@example.com'))->toBeTrue()
            ->and($mail->storeName)->toBe('GGStore.Id')
            ->and($mail->location)->toBe('ID (204.51.38.229)')
            ->and($mail->browser)->toBe('Windows - Chrome')
            ->and($mail->device)->toStartWith('Desktop (')
            ->and($mail->loggedInAt)->toBe('01 Jan 2027, 11:17:12 WIB')
            ->and($mail->contactEmail)->toBe('cs@ggstore.biz.id')
            ->and($mail->accountUrl)->toBe(route('main.profile.index'));

        $mail->assertHasSubject('Aktivitas Login di GGStore.Id');
        $mail->assertSeeInHtml('Hai Andri Google');
        $mail->assertSeeInHtml('ID (204.51.38.229)');
        $mail->assertSeeInHtml('Windows - Chrome');
        $mail->assertSeeInHtml('01 Jan 2027, 11:17:12 WIB');
        $mail->assertSeeInHtml('cs@ggstore.biz.id');

        return true;
    });
});

it('parses mobile User-Agent and omits country when header is missing', function () {
    Mail::fake();

    $socialiteUser = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'google-uid-notif-mobile',
        'name' => 'Mobile User',
        'email' => 'mobile.notif@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);

    $this->withServerVariables(['REMOTE_ADDR' => '103.119.237.133'])
        ->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36',
        ])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    Mail::assertQueued(GoogleLoginActivity::class, function (GoogleLoginActivity $mail) {
        return $mail->hasTo('mobile.notif@example.com')
            && $mail->location === '103.119.237.133'
            && $mail->browser === 'Android - Chrome'
            && str_starts_with($mail->device, 'Mobile (');
    });
});

it('does not send a login activity email when Google login is rejected or requires 2FA', function () {
    Mail::fake();

    $unverified = (new SocialiteUser)->setRaw(['email_verified' => false])->map([
        'id' => 'google-uid-unverified-notif',
        'name' => 'Unverified',
        'email' => 'unverified.notif@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($unverified);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'));

    Mail::assertNothingQueued();

    $twoFactorUser = User::factory()->create([
        'email' => 'twofactor.notif@example.com',
        'google_id' => 'google-uid-2fa-notif',
        'two_factor_secret' => encrypt('secret-code'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
    $twoFactorUser->assignRole('user');

    $twoFactorSocialite = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'google-uid-2fa-notif',
        'name' => $twoFactorUser->name,
        'email' => $twoFactorUser->email,
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($twoFactorSocialite);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('two-factor.login'));

    Mail::assertNothingQueued();
});

it('still completes Google login when sending the activity email fails', function () {
    $socialiteUser = (new SocialiteUser)->setRaw(['email_verified' => true])->map([
        'id' => 'google-uid-mail-failure',
        'name' => 'Resilient User',
        'email' => 'resilient.notif@example.com',
    ]);

    Socialite::shouldReceive('driver->user')->once()->andReturn($socialiteUser);
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Resend transport unavailable'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('after-login'));

    $user = User::where('email', 'resilient.notif@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
});
