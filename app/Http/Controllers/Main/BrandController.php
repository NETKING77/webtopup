<?php

namespace App\Http\Controllers\Main;

use App\Enums\CacheGroupEnum;
use App\Http\Controllers\Controller;
use App\Models\PPOB\PPOBBrand;
use App\Models\Web\Faq;
use App\Traits\WithVersionedCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class BrandController extends Controller
{
    use WithVersionedCache;

    public function search(Request $request): JsonResponse
    {
        $rawQuery = $request->query('q');
        $query = is_string($rawQuery) ? trim(mb_substr($rawQuery, 0, 100)) : '';

        if ($query === '') {
            return response()->json(['data' => []]);
        }

        $brands = PPOBBrand::query()
            ->select(['id', 'p_p_o_b_category_id', 'name', 'slug', 'order'])
            ->with([
                'category:id,name,slug',
                'media',
            ])
            ->where('status', true)
            ->searchStorefront($query)
            ->orderBy('order')
            ->limit(8)
            ->get()
            ->map(fn (PPOBBrand $brand) => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
                'image' => $brand->getFirstMediaUrl('thumbnail') ?: $brand->getFirstMediaUrl('image'),
                'category' => $brand->category ? [
                    'name' => $brand->category->name,
                    'slug' => $brand->category->slug,
                ] : null,
            ])
            ->values();

        return response()->json([
            'data' => $brands,
        ]);
    }

    public function show(PPOBBrand $brand): Response
    {
        abort_unless((bool) $brand->status, 404);

        $brand = $this->flexibleVersioned(CacheGroupEnum::BRANDS, "detail:{$brand->slug}", [1800, 3600], function () use ($brand) {
            $brand->load([
                'products' => fn ($query) => $query->where('status', true)->with('media'),
                'category',
                'media',
            ]);

            $brand->image = $brand->getFirstMediaUrl('image');
            $brand->thumbnail = $brand->getFirstMediaUrl('thumbnail');
            $brand->trending_background = $brand->getFirstMediaUrl('trending_background');
            $brand->banner = $brand->getFirstMediaUrl('banner');
            $brand->default_product_image = $brand->getFirstMediaUrl('default_product_image');

            $brand->products->each(function ($product) use ($brand) {
                $product->image = $product->getFirstMediaUrl('image') ?: $brand->default_product_image;
                $product->makeHidden('media');
            });

            $brand->makeHidden('media');

            return $brand;
        });

        $faqs = $this->flexibleVersioned(CacheGroupEnum::FAQS, 'active', [3600, 7200], function () {
            return Faq::where('status', true)->orderBy('order', 'asc')->get();
        });

        $setting = getSetting();
        $settingTitle = $setting['title'] ?? null;
        $settingFavicon = ($setting['favicon'] ?? null) ?: '/favicon.svg';

        return inertia()->render('main/BrandDetail', [
            'brand' => $brand,
            'faqs' => $faqs,
        ])->withViewData([
            'lcpImage' => $brand->banner ?: $brand->image,
            'meta' => [
                'title' => "{$brand->name} - Top Up Murah & Cepat | {$settingTitle}",
                'description' => "Top up {$brand->name} termurah dan terpercaya di {$settingTitle}. Proses instan, tersedia berbagai metode pembayaran.",
                'keywords' => "top up {$brand->name}, beli {$brand->name}, harga {$brand->name}, {$brand->name} murah, {$settingTitle}, topup game",
                'author' => $settingTitle,
                'application_name' => $settingTitle,
                'url' => route('product.show', $brand->slug),
                'image' => $brand->image ?: (config('app.url').$settingFavicon),
            ],
        ]);
    }
}
