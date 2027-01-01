<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\HandleInertiaRequests;
use App\Mail\GoogleLoginActivity;
use App\Models\Spatie\Role;
use App\Models\User;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

                // Prevent recycled/recreated Google Workspace email takeover when a different google_id is already bound.
                if (filled($existingByEmail->google_id) && $existingByEmail->google_id !== (string) $googleUser->getId()) {
                    return to_route('login')->withErrors([
                        'email' => 'Email ini sudah tertaut dengan akun Google lain.',
                    ]);
                }

                $user = $existingByEmail;
            }
        }

        $avatar = $this->resolveGoogleAvatar($googleUser->getAvatar(), $rawUser);

        if ($user) {
            $updates = [];

            if (! $user->google_id) {
                $updates['google_id'] = $googleUser->getId();
            }

            if ($avatar !== null && $user->avatar !== $avatar) {
                $updates['avatar'] = $avatar;
            }

            if ($updates !== []) {
                $user->update($updates);
                HandleInertiaRequests::forgetUserAuthCache($user->id);
            }

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'avatar' => $avatar,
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

        $this->sendLoginActivityNotification($user, $request);

        return to_route('after-login');
    }

    /**
     * Send a login activity notification email after a successful Google sign-in.
     */
    protected function sendLoginActivityNotification(User $user, Request $request): void
    {
        if (blank($user->email)) {
            return;
        }

        $storeName = (string) (getSetting('title') ?: config('app.name', 'GGStore.Id'));
        $contactEmail = trim((string) (getSetting('email') ?? '')) ?: null;
        $contactUrl = trim((string) (getSetting('cs') ?? '')) ?: null;
        $accountUrl = $user->hasAnyRole(['superadmin', 'admin'])
            ? route('cms.dashboard')
            : route('main.profile.index');

        try {
            Mail::to($user->email)->send(new GoogleLoginActivity(
                userName: $user->name ?: Str::before($user->email, '@'),
                storeName: $storeName,
                location: $this->resolveLoginLocation($request),
                browser: $this->resolveLoginBrowser($request),
                device: $this->resolveLoginDevice($request),
                loggedInAt: $this->formatLoginTimestamp(),
                accountUrl: $accountUrl,
                contactEmail: $contactEmail,
                contactUrl: $contactUrl,
            ));
        } catch (\Throwable $e) {
            Log::warning('Failed to send Google login activity email', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Resolve country code (when present via proxy headers) and IP address for the login alert.
     */
    protected function resolveLoginLocation(Request $request): string
    {
        $ip = trim((string) ($request->ip() ?? ''));
        $country = '';

        foreach (['CF-IPCountry', 'X-Country-Code', 'GeoIP-Country-Code'] as $header) {
            $candidate = Str::upper(trim((string) $request->header($header, '')));

            if (preg_match('/^[A-Z]{2}$/', $candidate) === 1 && ! in_array($candidate, ['XX', 'T1'], true)) {
                $country = $candidate;
                break;
            }
        }

        if ($country !== '' && $ip !== '') {
            return "{$country} ({$ip})";
        }

        if ($ip !== '') {
            return $ip;
        }

        return $country !== '' ? $country : 'Tidak diketahui';
    }

    /**
     * Parse OS and browser names from the request User-Agent header.
     */
    protected function resolveLoginBrowser(Request $request): string
    {
        $userAgent = trim((string) $request->userAgent());

        if ($userAgent === '') {
            return 'Tidak diketahui';
        }

        $os = match (true) {
            Str::contains($userAgent, ['iPhone', 'iPad', 'iPod'], ignoreCase: true) => 'iOS',
            Str::contains($userAgent, 'Android', ignoreCase: true) => 'Android',
            Str::contains($userAgent, 'Windows', ignoreCase: true) => 'Windows',
            Str::contains($userAgent, ['Macintosh', 'Mac OS X'], ignoreCase: true) => 'macOS',
            Str::contains($userAgent, ['Linux', 'X11'], ignoreCase: true) => 'Linux',
            default => 'OS Tidak Diketahui',
        };

        $browser = match (true) {
            Str::contains($userAgent, ['Edg/', 'EdgA/', 'EdgiOS/'], ignoreCase: true) => 'Edge',
            Str::contains($userAgent, ['OPR/', 'Opera'], ignoreCase: true) => 'Opera',
            Str::contains($userAgent, 'SamsungBrowser/', ignoreCase: true) => 'Samsung Internet',
            Str::contains($userAgent, ['Firefox/', 'FxiOS/'], ignoreCase: true) => 'Firefox',
            Str::contains($userAgent, ['Chrome/', 'CriOS/'], ignoreCase: true) => 'Chrome',
            Str::contains($userAgent, 'Safari/', ignoreCase: true) => 'Safari',
            default => 'Browser Tidak Diketahui',
        };

        return "{$os} - {$browser}";
    }

    /**
     * Build a readable device category and stable short fingerprint from request headers.
     */
    protected function resolveLoginDevice(Request $request): string
    {
        $userAgent = trim((string) $request->userAgent());

        if ($userAgent === '') {
            return 'Tidak diketahui';
        }

        $deviceType = match (true) {
            Str::contains($userAgent, ['iPad', 'Tablet'], ignoreCase: true)
                || (Str::contains($userAgent, 'Android', ignoreCase: true) && ! Str::contains($userAgent, 'Mobile', ignoreCase: true)) => 'Tablet',
            Str::contains($userAgent, ['Mobile', 'iPhone', 'iPod', 'Android'], ignoreCase: true) => 'Mobile',
            default => 'Desktop',
        };

        $fingerprint = substr(
            hash('sha256', $userAgent.'|'.trim((string) $request->header('Accept-Language', ''))),
            0,
            16
        );

        return "{$deviceType} ({$fingerprint})";
    }

    /**
     * Format the login timestamp in the configured display timezone.
     */
    protected function formatLoginTimestamp(): string
    {
        $timezone = (string) config('app.timezone_display', 'Asia/Jakarta');
        $timestamp = now()->timezone($timezone);

        $zoneLabel = match ($timezone) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $timestamp->format('P'),
        };

        return $timestamp->format('d M Y, H:i:s').' '.$zoneLabel;
    }

    /**
     * Resolve and sanitize the Google profile avatar URL.
     *
     * @param  array<string, mixed>  $rawUser
     */
    protected function resolveGoogleAvatar(?string $avatar, array $rawUser): ?string
    {
        $rawPicture = is_string($rawUser['picture'] ?? null) ? $rawUser['picture'] : '';
        $candidate = trim((string) ($avatar ?: $rawPicture));

        if ($candidate === '' || strlen($candidate) > 2048) {
            return null;
        }

        if (filter_var($candidate, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = Str::lower((string) parse_url($candidate, PHP_URL_SCHEME));
        if ($scheme !== 'https') {
            return null;
        }

        return $candidate;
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
