<?php

namespace App\Actions\Cms\PPOB\ImportDigiflazz;

use App\Enums\CacheGroupEnum;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\PPOB\PPOBProduct;
use App\Services\DigiflazzService;
use App\Traits\WithVersionedCache;

class SyncPPOBProductAction
{
    use WithVersionedCache;

    public function __construct(
        public readonly DigiflazzService $digiflazzService,
    ) {}

    /**
     * Handle the action.
     */
    public function handle(): void
    {
        $products = $this->digiflazzService->getPrepaidProducts();

        if (! is_array($products) || $products === []) {
            return;
        }

        $categories = PPOBCategory::query()->get()->keyBy('name');
        $brands = PPOBBrand::query()
            ->get()
            ->keyBy(fn (PPOBBrand $brand) => $brand->p_p_o_b_category_id.'|'.$brand->name);
        $existingProducts = PPOBProduct::query()
            ->where('provider', 'digiflazz')
            ->get()
            ->keyBy(fn (PPOBProduct $product) => $product->p_p_o_b_brand_id.'|'.$product->sku);

        $nextBrandOrder = (int) (PPOBBrand::max('order') ?? 0);

        foreach ($products as $productData) {
            if (
                ! is_array($productData)
                || empty($productData['category'])
                || empty($productData['brand'])
                || empty($productData['buyer_sku_code'])
                || empty($productData['product_name'])
                || ! isset($productData['price'])
                || ! is_numeric($productData['price'])
            ) {
                continue;
            }

            $categoryName = (string) $productData['category'];
            $brandName = (string) $productData['brand'];
            $sku = (string) $productData['buyer_sku_code'];
            $buyPrice = (int) round((float) $productData['price']);
            $sellPrice = (int) round($buyPrice * 1.1);

            $category = $categories->get($categoryName);
            if (! $category) {
                $category = PPOBCategory::create([
                    'name' => $categoryName,
                    'description' => 'Imported from Digiflazz',
                    'status' => true,
                ]);
                $categories->put($categoryName, $category);
            }

            $brandKey = $category->id.'|'.$brandName;
            $brand = $brands->get($brandKey);
            if (! $brand) {
                $nextBrandOrder++;
                $brand = PPOBBrand::create([
                    'p_p_o_b_category_id' => $category->id,
                    'name' => $brandName,
                    'provider' => 'digiflazz',
                    'description' => 'Imported from Digiflazz',
                    'featured' => false,
                    'order' => $nextBrandOrder,
                    'settings' => [
                        'type' => 'id',
                        'label_id' => 'uid',
                    ],
                    'status' => true,
                ]);
                $brands->put($brandKey, $brand);
            }

            $productKey = $brand->id.'|'.$sku;
            $existingProduct = $existingProducts->get($productKey);
            if ($existingProduct) {
                $existingProduct->update([
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                ]);
            } else {
                $createdProduct = PPOBProduct::create([
                    'p_p_o_b_brand_id' => $brand->id,
                    'sku' => $sku,
                    'provider' => 'digiflazz',
                    'name' => (string) $productData['product_name'],
                    'description' => 'Imported from Digiflazz',
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'status' => true,
                ]);
                $existingProducts->put($productKey, $createdProduct);
            }
        }

        $this->flushCacheGroup(CacheGroupEnum::BRANDS, CacheGroupEnum::CATEGORIES);
    }
}
