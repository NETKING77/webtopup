<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function isEnabled(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    /**
     * Verify a Cloudflare Turnstile token via official Siteverify API (fail-closed).
     */
    public function verify(?string $token, ?string $remoteIp = null, ?string $expectedAction = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', array_filter([
                    'secret' => (string) config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $remoteIp,
                ]));

            if (! $response->successful()) {
                return false;
            }

            $result = $response->json();

            if (! is_array($result) || ($result['success'] ?? false) !== true) {
                return false;
            }

            if ($expectedAction !== null && ($result['action'] ?? '') !== $expectedAction) {
                return false;
            }

            $allowedHostnames = config('services.turnstile.hostnames', []);
            if (! empty($allowedHostnames)) {
                $hostname = (string) ($result['hostname'] ?? '');
                if (! in_array($hostname, $allowedHostnames, true)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Cloudflare Turnstile siteverify failed', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
