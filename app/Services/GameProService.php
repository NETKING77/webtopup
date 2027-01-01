<?php

namespace App\Services;

use App\Models\Account\Account;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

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
                throw new \Exception('Unsupported game');
            }

            $cacheKey = 'gameidpro:'.$game.':'.$server.':'.$uid;
            $cachedData = Cache::get($cacheKey);

            if (! is_array($cachedData)) {
                // Check game account
                $response = Http::timeout(10)->get($this->apiUrl.'/merchant/'.$this->merchantId.'/cek-username/'.$game, [
                    'user_id' => $uid.$server,
                    'signature' => md5($this->merchantId.$this->secretKey),
                ]);

                $data = $response->json();

                if (! $response->successful() || ! is_array($data)) {
                    throw new \Exception('Failed to verify game ID');
                }

                // Only cache valid responses so transient API/network failures are not cached for 30 days.
                if (($data['status'] ?? 0) === 0) {
                    throw new \Exception($data['message'] ?? 'Invalid game ID');
                }

                $cachedData = $data;
                Cache::put($cacheKey, $cachedData, now()->addMonth());
            }

            // Raise exception if status is false
            if (($cachedData['status'] ?? 0) === 0) {
                throw new \Exception('Invalid game ID');
            }

            return [
                'status' => true,
                'message' => $cachedData['message'] ?? 'Success',
                'data' => $cachedData['data'] ?? null,
            ];
        } catch (\Exception $e) {
            return [
                'status' => false,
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
