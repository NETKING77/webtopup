<?php

namespace App\Services;

use App\Models\Account\Account;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GameProService
{
    public array $gameList = [
        'mobilelegend',
        'freefire',
    ];

    /**
     * Constructor for GameProService
     **/
    public function __construct(
        public ?string $apiUrl = null,
        public ?string $secretKey = null,
        public ?string $merchantId = null,
    ) {
        $this->apiUrl = $apiUrl ?? config('gamepro.api_url');
        $this->secretKey = $secretKey ?? config('gamepro.secret_key');
        $this->merchantId = $merchantId ?? config('gamepro.merchant_id');
    }

    public function isIdValid(
        string $game,
        ?string $server,
        string $uid,
    ) {
        try {
            if (! in_array($game, $this->gameList, true)) {
                return [
                    'status' => false,
                    'error_type' => 'invalid_id',
                    'message' => 'Unsupported game',
                    'data' => null,
                ];
            }

            if (blank($this->apiUrl) || blank($this->merchantId) || blank($this->secretKey)) {
                Log::warning('GameProService is missing API configuration.', [
                    'game' => $game,
                    'has_api_url' => filled($this->apiUrl),
                    'has_merchant_id' => filled($this->merchantId),
                    'has_secret_key' => filled($this->secretKey),
                ]);

                return [
                    'status' => false,
                    'error_type' => 'service_unavailable',
                    'message' => 'Game ID check service is not configured',
                    'data' => null,
                ];
            }

            $cacheKey = 'gameidpro:'.$game.':'.$server.':'.$uid;
            $cachedData = Cache::get($cacheKey);

            if (! is_array($cachedData)) {
                // Check game account
                $response = Http::timeout(10)->get(rtrim($this->apiUrl, '/').'/merchant/'.$this->merchantId.'/cek-username/'.$game, [
                    'user_id' => $uid.$server,
                    'signature' => md5($this->merchantId.$this->secretKey),
                ]);

                $data = $response->json();

                if (! $response->successful() || ! is_array($data)) {
                    Log::warning('GameProService HTTP verification failed.', [
                        'game' => $game,
                        'http_status' => $response->status(),
                    ]);

                    return [
                        'status' => false,
                        'error_type' => 'service_unavailable',
                        'message' => 'Failed to verify game ID',
                        'data' => null,
                    ];
                }

                // Only cache valid responses so transient API/network failures are not cached for 30 days.
                if (empty($data['status'])) {
                    $errorMessage = (string) ($data['error_msg'] ?? $data['message'] ?? 'Invalid game ID');
                    $rc = isset($data['rc']) ? (int) $data['rc'] : null;
                    $isServiceError = $rc === 500
                        || str_contains(strtolower($errorMessage), 'unauthorized')
                        || str_contains(strtolower($errorMessage), 'signature');

                    Log::warning('GameProService API returned failure.', [
                        'game' => $game,
                        'rc' => $rc,
                        'error_msg' => $errorMessage,
                    ]);

                    return [
                        'status' => false,
                        'error_type' => $isServiceError ? 'service_unavailable' : 'invalid_id',
                        'message' => $errorMessage,
                        'data' => null,
                    ];
                }

                $responseData = is_array($data['data'] ?? null) ? $data['data'] : [];
                $isValidAccount = ($responseData['is_valid'] ?? true) !== false;
                $username = trim((string) ($responseData['username'] ?? ''));

                if (! $isValidAccount || $username === '') {
                    return [
                        'status' => false,
                        'error_type' => 'invalid_id',
                        'message' => (string) ($data['error_msg'] ?? $data['message'] ?? 'Invalid game ID'),
                        'data' => null,
                    ];
                }

                $cachedData = $data;
                Cache::put($cacheKey, $cachedData, now()->addMonth());
            }

            // Reject cached falsy status
            if (empty($cachedData['status'])) {
                return [
                    'status' => false,
                    'error_type' => 'invalid_id',
                    'message' => 'Invalid game ID',
                    'data' => null,
                ];
            }

            return [
                'status' => true,
                'message' => $cachedData['message'] ?? 'Success',
                'data' => $cachedData['data'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::warning('GameProService exception during verification.', [
                'game' => $game,
                'exception' => $e->getMessage(),
            ]);

            return [
                'status' => false,
                'error_type' => 'service_unavailable',
                'message' => $e->getMessage(),
                'data' => null,
            ];
        }
    }

    public function resolveAccount(
        string $game,
        string $uid,
        ?string $server = null,
    ): array {
        // Clear uid and server only allow number and letter and no space
        $uid = preg_replace('/[^a-zA-Z0-9]/', '', $uid);
        $server = $server ? preg_replace('/[^a-zA-Z0-9]/', '', $server) : null;

        // Check local database first (exact match on server to prevent cross-server enumeration)
        $accountQuery = Account::where('game', $game)->where('uid', $uid);
        if ($server !== null && $server !== '') {
            $accountQuery->where('server', $server);
        } else {
            $accountQuery->whereNull('server');
        }
        $account = $accountQuery->first();

        if ($account) {
            return [
                'status' => true,
                'source' => 'database',
                'data' => [
                    'username' => $account->username,
                ],
            ];
        }

        // Check against API
        $check = $this->isIdValid($game, $server, $uid);

        if ($check['status']) {
            $apiData = is_array($check['data'] ?? null) ? $check['data'] : [];
            $username = (string) ($apiData['username'] ?? 'Unknown');

            Account::updateOrCreate(
                [
                    'game' => $game,
                    'uid' => $uid,
                    'server' => $server,
                ],
                [
                    'username' => $username,
                    'meta' => $apiData !== [] ? $apiData : null,
                ],
            );

            return [
                'status' => true,
                'source' => 'api',
                'data' => [
                    'username' => $username,
                ],
            ];
        }

        return $check;
    }
}
