<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    public const CACHE_KEY = 'currency:usd_idr_rate';

    public const FAILED_TTL_SECONDS = 600;

    public const MIN_VALID_RATE = 1000.0;

    public const MAX_VALID_RATE = 1000000.0;

    /**
     * Resolve active USD to IDR exchange rate according to CMS settings.
     *
     * @return array{
     *     usd_to_idr: float,
     *     source: 'auto'|'manual'|'fallback',
     *     mode: 'auto'|'manual',
     *     manual_rate: float,
     *     updated_at: string|null
     * }
     */
    public function getUsdToIdrRate(): array
    {
        $mode = $this->resolveMode();
        $manualRate = $this->resolveManualRate();

        if ($mode === 'manual') {
            return [
                'usd_to_idr' => $manualRate,
                'source' => 'manual',
                'mode' => 'manual',
                'manual_rate' => $manualRate,
                'updated_at' => null,
            ];
        }

        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && isset($cached['rate']) && $this->isValidRate((float) $cached['rate'])) {
            return [
                'usd_to_idr' => (float) $cached['rate'],
                'source' => 'auto',
                'mode' => 'auto',
                'manual_rate' => $manualRate,
                'updated_at' => is_string($cached['updated_at'] ?? null) ? $cached['updated_at'] : null,
            ];
        }

        if (is_array($cached) && ($cached['failed'] ?? false) === true) {
            return $this->fallbackResult($manualRate);
        }

        if (! config('currency.live_fetch', true)) {
            return $this->fallbackResult($manualRate);
        }

        return $this->fetchAndCacheAutoRate($manualRate);
    }

    /**
     * Force-refresh the automatic USD -> IDR rate from the external API.
     *
     * @return array{
     *     usd_to_idr: float,
     *     source: 'auto'|'manual'|'fallback',
     *     mode: 'auto'|'manual',
     *     manual_rate: float,
     *     updated_at: string|null
     * }
     */
    public function refreshAutoRate(): array
    {
        $this->forgetCache();

        $manualRate = $this->resolveManualRate();
        $mode = $this->resolveMode();

        if ($mode === 'manual') {
            return [
                'usd_to_idr' => $manualRate,
                'source' => 'manual',
                'mode' => 'manual',
                'manual_rate' => $manualRate,
                'updated_at' => null,
            ];
        }

        if (! config('currency.live_fetch', true)) {
            return $this->fallbackResult($manualRate);
        }

        return $this->fetchAndCacheAutoRate($manualRate);
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return 'auto'|'manual'
     */
    private function resolveMode(): string
    {
        $configured = getSetting('currency_rate_mode');
        if (in_array($configured, ['auto', 'manual'], true)) {
            return $configured;
        }

        $default = config('currency.default_mode', 'auto');

        return in_array($default, ['auto', 'manual'], true) ? $default : 'auto';
    }

    private function resolveManualRate(): float
    {
        $configured = getSetting('currency_usd_rate');
        if (is_numeric($configured) && $this->isValidRate((float) $configured)) {
            return round((float) $configured, 2);
        }

        $default = (float) config('currency.default_usd_rate', 16000.0);

        return $this->isValidRate($default) ? round($default, 2) : 16000.0;
    }

    /**
     * @return array{
     *     usd_to_idr: float,
     *     source: 'auto'|'fallback',
     *     mode: 'auto',
     *     manual_rate: float,
     *     updated_at: string|null
     * }
     */
    private function fetchAndCacheAutoRate(float $manualRate): array
    {
        $apiUrl = (string) config('currency.api_url', 'https://open.er-api.com/v6/latest/USD');
        $ttl = max(300, (int) config('currency.cache_ttl', 43200));

        try {
            $response = Http::connectTimeout(2)
                ->timeout(3)
                ->acceptJson()
                ->get($apiUrl);

            if ($response->successful()) {
                $rate = $response->json('rates.IDR');

                if (is_numeric($rate) && $this->isValidRate((float) $rate)) {
                    $normalized = round((float) $rate, 2);
                    $updatedAt = now()->toIso8601String();

                    Cache::put(self::CACHE_KEY, [
                        'rate' => $normalized,
                        'updated_at' => $updatedAt,
                    ], $ttl);

                    return [
                        'usd_to_idr' => $normalized,
                        'source' => 'auto',
                        'mode' => 'auto',
                        'manual_rate' => $manualRate,
                        'updated_at' => $updatedAt,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to fetch automatic USD/IDR exchange rate', [
                'url' => $apiUrl,
                'error' => $e->getMessage(),
            ]);
        }

        Cache::put(self::CACHE_KEY, ['failed' => true], self::FAILED_TTL_SECONDS);

        return $this->fallbackResult($manualRate);
    }

    /**
     * @return array{
     *     usd_to_idr: float,
     *     source: 'fallback',
     *     mode: 'auto',
     *     manual_rate: float,
     *     updated_at: null
     * }
     */
    private function fallbackResult(float $manualRate): array
    {
        return [
            'usd_to_idr' => $manualRate,
            'source' => 'fallback',
            'mode' => 'auto',
            'manual_rate' => $manualRate,
            'updated_at' => null,
        ];
    }

    private function isValidRate(float $rate): bool
    {
        return is_finite($rate) && $rate >= self::MIN_VALID_RATE && $rate <= self::MAX_VALID_RATE;
    }
}
