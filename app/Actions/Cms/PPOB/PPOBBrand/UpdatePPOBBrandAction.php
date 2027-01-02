<?php

namespace App\Actions\Cms\PPOB\PPOBBrand;

use App\Enums\CacheGroupEnum;
use App\Models\PPOB\PPOBBrand;
use App\Traits\WithMediaCollection;
use App\Traits\WithVersionedCache;
use Illuminate\Http\UploadedFile;

class UpdatePPOBBrandAction
{
    use WithMediaCollection, WithVersionedCache;

    /**
     * Handle the action.
     */
    public function handle(PPOBBrand $brand, array $data): bool
    {
        if (($data['image'] ?? null) instanceof UploadedFile) {
            $this->saveMedia(
                model: $brand,
                file: $data['image'],
                collection: 'image',
            );
        }

        if (($data['thumbnail'] ?? null) instanceof UploadedFile) {
            $this->saveMedia(
                model: $brand,
                file: $data['thumbnail'],
                collection: 'thumbnail',
            );
        } elseif (filter_var($data['remove_thumbnail'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $this->deleteMedia(
                model: $brand,
                collection: 'thumbnail',
            );
        }

        if (($data['trending_background'] ?? null) instanceof UploadedFile) {
            $this->saveMedia(
                model: $brand,
                file: $data['trending_background'],
                collection: 'trending_background',
            );
        } elseif (filter_var($data['remove_trending_background'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $this->deleteMedia(
                model: $brand,
                collection: 'trending_background',
            );
        }

        if (($data['banner'] ?? null) instanceof UploadedFile) {
            $this->saveMedia(
                model: $brand,
                file: $data['banner'],
                collection: 'banner',
            );
        }

        if (($data['default_product_image'] ?? null) instanceof UploadedFile) {
            $this->saveMedia(
                model: $brand,
                file: $data['default_product_image'],
                collection: 'default_product_image',
            );
        }

        $brand->products()->where('provider', $brand->provider)->update([
            'provider' => $data['provider'] ?? $brand->provider,
        ]);

        $result = $brand->update($data);

        $this->flushCacheGroup(CacheGroupEnum::BRANDS, CacheGroupEnum::CATEGORIES);

        return $result;
    }
}
