<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Spatie\Role;
use App\Models\User;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        abort_unless(
            filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            404,
            'Google OAuth is not configured.'
        );

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(
            filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
            404,
            'Google OAuth is not configured.'
        );

        try {
            $driver = Socialite::driver('google');

            if ($driver instanceof AbstractProvider) {
                $verify = $this->resolveHttpVerifyOption();

                if (is_string($verify)) {
                    $driver->setHttpClient(new GuzzleClient([
                        'verify' => $verify,
                    ]));
                }
            }

            $googleUser = $driver->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth callback failed', [
                'error' => $e->getMessage(),
                'redirect_uri' => $this->resolvedRedirectUri(),
            ]);

            return to_route('login')->withErrors([
                'email' => 'Gagal login dengan Google. Silakan coba lagi.',
            ]);
        }

        $email = Str::lower((string) $googleUser->getEmail());
        $rawUser = is_array($googleUser->user ?? null) ? $googleUser->user : [];
        $hasVerificationClaim = array_key_exists('email_verified', $rawUser) || array_key_exists('verified_email', $rawUser);
        $emailVerified = $hasVerificationClaim
            ? (bool) ($rawUser['email_verified'] ?? $rawUser['verified_email'] ?? false)
            : false;

        if ($email === '' || ($hasVerificationClaim && ! $emailVerified)) {
            return to_route('login')->withErrors([
                'email' => 'Akun Google tidak memiliki alamat email yang terverifikasi.',
            ]);
        }

        if (! $hasVerificationClaim) {
            return to_route('login')->withErrors([
                'email' => 'Akun Google tidak memiliki alamat email yang terverifikasi.',
            ]);
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if (! $user) {
            $existingByEmail = User::where('email', $email)->first();

            if ($existingByEmail) {
                // Never auto-link privileged CMS accounts by email alone.
                if ($existingByEmail->hasAnyRole(['superadmin', 'admin'])) {
                    return to_route('login')->withErrors([
                        'email' => 'Akun admin tidak dapat ditautkan otomatis melalui Google. Silakan login menggunakan password.',
                    ]);
                }

                $user = $existingByEmail;
            }
        }

        if ($user) {
            if (! $user->google_id) {
                $user->update(['google_id' => $googleUser->getId()]);
            }
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'password' => Str::random(32),
            ]);

            $user->markEmailAsVerified();

            if (Role::where('name', 'user')->where('guard_name', 'api')->exists()) {
                $user->assignRole('user');
            }
        }

        // Enforce Fortify 2FA challenge if the user has 2FA enabled.
        if (method_exists($user, 'hasEnabledTwoFactorAuthentication') && $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => true,
            ]);

            return to_route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return to_route('after-login');
    }

    /**
     * Resolve the effective Google OAuth callback URI for diagnostics.
     */
    protected function resolvedRedirectUri(): string
    {
        $configured = (string) config('services.google.redirect', '/auth/google/callback');

        return Str::startsWith($configured, '/')
            ? url($configured)
            : $configured;
    }

    /**
     * Resolve a valid CA certificate bundle path on Windows when PHP ini lacks curl.cainfo.
     */
    protected function resolveHttpVerifyOption(): string|bool
    {
        $configuredBundle = config('services.google.ca_bundle');
        if (is_string($configuredBundle) && $configuredBundle !== '' && is_file($configuredBundle)) {
            return $configuredBundle;
        }

        $curlCaInfo = (string) ini_get('curl.cainfo');
        $openSslCaFile = (string) ini_get('openssl.cafile');

        if (($curlCaInfo !== '' && is_file($curlCaInfo)) || ($openSslCaFile !== '' && is_file($openSslCaFile))) {
            return true;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $phpDir = dirname(PHP_BINARY);
            $candidates = [
                $phpDir.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem',
                $phpDir.DIRECTORY_SEPARATOR.'cacert.pem',
                'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
                'C:\\Program Files\\Git\\ucrt64\\etc\\ssl\\certs\\ca-bundle.crt',
                'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
                'C:\\Program Files (x86)\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
                'C:\\laragon\\etc\\ssl\\cacert.pem',
                'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return true;
    }
}
