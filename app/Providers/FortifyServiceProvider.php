<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Services\EmailVerificationOtpService;
use App\Services\TurnstileService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse as EmailVerificationNotificationSentResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(EmailVerificationNotificationSentResponseContract::class, fn () => new class implements EmailVerificationNotificationSentResponseContract
        {
            public function toResponse($request)
            {
                return $request->wantsJson()
                    ? new JsonResponse('', 202)
                    : back(fallback: route('home'))->with('status', Fortify::VERIFICATION_LINK_SENT);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureMailNotifications();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request) {
            $turnstile = app(TurnstileService::class);

            if ($turnstile->isEnabled() && ! $request->attributes->get('_turnstile_login_verified', false)) {
                $token = $request->input('cf_turnstile_response') ?? $request->input('cf-turnstile-response');
                if (! $turnstile->verify(is_string($token) ? $token : null, $request->ip(), 'login')) {
                    throw ValidationException::withMessages([
                        'cf_turnstile_response' => 'Verifikasi keamanan Cloudflare Turnstile gagal. Silakan coba lagi.',
                    ]);
                }

                $request->attributes->set('_turnstile_login_verified', true);
            }

            $user = User::where('email', Str::lower((string) $request->input(Fortify::username())))->first();

            if ($user && Hash::check((string) $request->input('password'), $user->password)) {
                return $user;
            }

            return null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
            'email' => $request->user()?->email,
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register'));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }

    /**
     * Configure localized and branded email notifications for OTP verification and password reset.
     */
    private function configureMailNotifications(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $verificationUrl): MailMessage {
            $storeName = (string) (getSetting('title') ?: config('app.name', 'GGStore.Id'));
            $contactEmail = trim((string) (getSetting('email') ?? '')) ?: null;
            $contactUrl = trim((string) (getSetting('cs') ?? '')) ?: null;
            $email = method_exists($notifiable, 'getEmailForVerification')
                ? (string) $notifiable->getEmailForVerification()
                : (string) ($notifiable->email ?? '');
            $userName = trim((string) ($notifiable->name ?? '')) ?: Str::before($email, '@');

            $code = $notifiable instanceof User
                ? app(EmailVerificationOtpService::class)->issue($notifiable)
                : '';

            return (new MailMessage)
                ->subject("Kode OTP Verifikasi Akun {$storeName}")
                ->view('mail.auth.verify-email-otp', [
                    'userName' => $userName,
                    'storeName' => $storeName,
                    'code' => $code,
                    'expireMinutes' => EmailVerificationOtpService::EXPIRE_MINUTES,
                    'verificationUrl' => $verificationUrl,
                    'contactEmail' => $contactEmail,
                    'contactUrl' => $contactUrl,
                ]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $storeName = (string) (getSetting('title') ?: config('app.name', 'GGStore.Id'));
            $contactEmail = trim((string) (getSetting('email') ?? '')) ?: null;
            $contactUrl = trim((string) (getSetting('cs') ?? '')) ?: null;
            $expireMinutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            $email = method_exists($notifiable, 'getEmailForPasswordReset')
                ? (string) $notifiable->getEmailForPasswordReset()
                : (string) ($notifiable->email ?? '');
            $userName = trim((string) ($notifiable->name ?? '')) ?: Str::before($email, '@');

            $resetUrl = url(route('password.reset', [
                'token' => $token,
                'email' => $email,
            ], false));

            return (new MailMessage)
                ->subject("Reset Kata Sandi Akun {$storeName}")
                ->view('mail.auth.reset-password', [
                    'userName' => $userName,
                    'storeName' => $storeName,
                    'resetUrl' => $resetUrl,
                    'expireMinutes' => $expireMinutes,
                    'contactEmail' => $contactEmail,
                    'contactUrl' => $contactUrl,
                ]);
        });
    }
}
