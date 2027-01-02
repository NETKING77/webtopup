<?php

namespace App\Http\Controllers\Main;

use App\Enums\CacheGroupEnum;
use App\Http\Controllers\Controller;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\Web\Slider;
use App\Traits\WithVersionedCache;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    use WithVersionedCache;

    /**
     * Highest page number kept in cache, so a crafted `?page=` cannot grow the
     * keyspace without bound. Anything past this is served straight from the database.
     */
    private const MAX_CACHED_PAGE = 5;

    /**
     * Display the main home page.
     */
    public function index(Request $request)
    {
        $setting = getSetting();
        $settingTitle = $setting['title'] ?? null;
        $settingFavicon = ($setting['favicon'] ?? null) ?: '/favicon.svg';

        $sliders = $this->flexibleVersioned(CacheGroupEnum::SLIDERS, 'home', [3600, 7200], function () {
            return Slider::query()
                ->with('media')
                ->where('status', true)
                ->orderBy('order')
                ->get()
                ->map(function ($slider) {
                    $slider->image = $slider->getFirstMediaUrl('image');
                    $slider->makeHidden('media');

                    return $slider;
                });
        });

        $categories = $this->flexibleVersioned(CacheGroupEnum::CATEGORIES, 'home', [1800, 3600], function () {
            return PPOBCategory::query()
                ->with('media')
                ->withCount('activeBrands')
                ->where('status', true)
                ->get()
                ->map(function ($category) {
                    $category->image = $category->getFirstMediaUrl('image');
                    $category->makeHidden('media');

                    return $category;
                });
        });

        $featuredBrands = $this->flexibleVersioned(CacheGroupEnum::BRANDS, 'home:featured', [1800, 3600], function () {
            return PPOBBrand::query()
                ->with('category', 'media')
                ->where('featured', true)
                ->where('status', true)
                ->orderBy('order')
                ->limit(6)
                ->get()
                ->map(function ($brand) {
                    $brand->image = $brand->getFirstMediaUrl('image');
                    $brand->thumbnail = $brand->getFirstMediaUrl('thumbnail');
                    $brand->trending_background = $brand->getFirstMediaUrl('trending_background');
                    $brand->makeHidden('media');

                    return $brand;
                });
        });

        // Filter category (resolve from cached list before hitting the database)
        $category = null;
        if ($request->filled('category')) {
            $categorySlug = $request->string('category')->toString();
            $category = $categories->firstWhere('slug', $categorySlug)
                ?? PPOBCategory::where('slug', $categorySlug)->first();
        }

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim(mb_substr($rawSearch, 0, 100)) : '';

        return inertia()->render('main/Home', [
            'sliders' => $sliders,
            'brands' => inertia()->scroll(fn () => $this->paginateBrands($request, $category, $search)),
            'featured_brands' => $featuredBrands,
            'categories' => $categories,
            'search' => $search,
        ])->withViewData([
            'lcpImage' => $search === ''
                ? ($sliders->first()?->image ?: $featuredBrands->first()?->image)
                : null,
            'meta' => [
                'title' => $settingTitle,
                'description' => "Selamat datang di {$settingTitle}, tempat topup game termurah dan terpercaya! Nikmati berbagai penawaran menarik untuk topup game favoritmu dengan harga terbaik. Bergabunglah sekarang dan rasakan pengalaman topup yang mudah, cepat, dan aman hanya di {$settingTitle}!",
                'keywords' => "{$settingTitle}, topup game, topup murah, topup terpercaya, penawaran menarik, harga terbaik, pengalaman topup mudah, cepat, aman",
                'author' => $settingTitle,
                'application_name' => $settingTitle,
                'url' => route('home'),
                'image' => config('app.url').$settingFavicon,
            ],
        ]);
    }

    /**
     * Paginated brands for the infinite scroll section, cached per category and page.
     */
    private function paginateBrands(Request $request, ?PPOBCategory $category, string $search = '')
    {
        $page = max(1, (int) $request->query('page', 1));

        if ($search !== '' || $page > self::MAX_CACHED_PAGE) {
            return $this->brandsQuery($category, $search);
        }

        $categoryKey = $category?->slug ?: 'all';

        return $this->flexibleVersioned(
            CacheGroupEnum::BRANDS,
            "home:list:{$categoryKey}:page:{$page}",
            [600, 1200],
            fn () => $this->brandsQuery($category),
        );
    }

    private function brandsQuery(?PPOBCategory $category, string $search = '')
    {
        $appends = array_filter([
            'category' => $category?->slug,
            'search' => $search !== '' ? $search : null,
        ], static fn ($value) => $value !== null);

        return PPOBBrand::query()
            ->with('category', 'media')
            ->when($category, fn ($query) => $query->where('p_p_o_b_category_id', $category->id))
            ->when($search !== '', fn ($query) => $query->searchStorefront($search))
            ->where('status', true)
            ->orderBy('order')
            ->simplePaginate(12)
            ->appends($appends)
            ->through(function ($brand) {
                $brand->image = $brand->getFirstMediaUrl('image');
                $brand->makeHidden('media');

                return $brand;
            });
    }
}
