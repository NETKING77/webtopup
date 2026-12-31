<?php

namespace App\Actions\Main;

use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBProduct;
use App\Services\GameProService;
use Illuminate\Support\Str;

class CheckGameAccountAction
{
    public function __construct(
        protected GameProService $gameProService,
    ) {}

    /**
     * Handle the action.
     */
    public function handle(array $data): array
    {
        $brandName = '';

        if (isset($data['product_id'])) {
            $product = PPOBProduct::with('brand')->find((int) $data['product_id']);
            $brandName = (string) ($product?->brand?->name ?? '');
        } elseif (isset($data['slug'])) {
            $brand = PPOBBrand::where('slug', $data['slug'])->firstOrFail();
            $brandName = (string) $brand->name;
        }

        // Currently only Mobile Legends is supported for check
        if (! Str::contains(strtolower($brandName), 'mobile legend')) {
            return [
                'status' => false,
                'message' => 'Validasi akun game tidak didukung untuk produk ini.',
            ];
        }

        if (! filled($data['server_id'] ?? null)) {
            return [
                'status' => false,
                'message' => 'Server ID wajib diisi.',
            ];
        }

        return $this->gameProService->resolveAccount(
            game: 'mobilelegend',
            uid: (string) $data['account_id'],
            server: (string) $data['server_id'],
        );
    }
}
