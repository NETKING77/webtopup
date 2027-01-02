<?php

namespace App\Http\Middleware;

use App\Models\Menu\Menu;
use App\Services\ExchangeRateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Public setting keys safe and needed for global layout/storefront rendering.
     * Excludes private WhatsApp templates, provider config, and heavy legal HTML pages.
     *
     * @var array<int, string>
     */
    private const PUBLIC_SETTING_KEYS = [
        'title',
        'cms_title',
        'email',
        'phone',
        'logo',
        'icon',
        'favicon',
        'footer_logo',
        'footer_description',
        'cs',
        'social_whatsapp',
        'social_instagram',
        'social_facebook',
        'social_x',
        'manual_transfer_type',
        'manual_transfer_bank',
        'manual_transfer_bank_logo',
        'manual_transfer_account_name',
        'manual_transfer_account_number',
        'maintenance_status',
        'maintenance_title',
        'maintenance_description',
        'maintenance_image',
    ];

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        public ExchangeRateService $exchangeRateService,
    ) {}

    /**
     * Invalidate cached auth payload and bump client once-prop version for a user.
     */
    public static function forgetUserAuthCache(int $userId): void
    {
        $globalVer = (int) Cache::get('auth:ver:global', 1);
        Cache::forget('auth:user:'.$userId);
        if ($globalVer > 1) {
            Cache::forget("auth:user:{$userId}:v{$globalVer}");
        }
        self::bumpCacheVersion('auth:ver:user:'.$userId);
    }

    /**
     * Invalidate cached permissions for all authenticated users when role permissions change.
     */
    public static function forgetAllAuthCaches(): void
    {
        self::bumpCacheVersion('auth:ver:global');
    }

    /**
     * Invalidate cached sidebar menus and bump client once-prop version for a role.
     */
    public static function forgetRoleMenusCache(int $roleId): void
    {
        Cache::forget('menus:role:'.$roleId);
        self::bumpCacheVersion('menus:ver:global');
    }

    private static function bumpCacheVersion(string $key): void
    {
        if (Cache::increment($key) === false) {
            Cache::forever($key, 2);
        }
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $setting = getSetting();
        $publicSetting = is_array($setting)
            ? Arr::only($setting, self::PUBLIC_SETTING_KEYS)
            : [];

        $user = $request->user();
        $isCmsUser = $user?->hasAnyRole(['superadmin', 'admin']) ?? false;
        $isCmsScope = $isCmsUser && $request->is('cms', 'cms/*', 'settings', 'settings/*');
        $scopeKey = $isCmsScope ? 'cms' : 'public';

        $userId = $user?->id ?? 0;
        $userVer = $user ? (int) Cache::get('auth:ver:user:'.$userId, 1) : 0;
        $globalVer = $user ? (int) Cache::get('auth:ver:global', 1) : 0;
        $menuGlobalVer = ($user && $isCmsScope) ? (int) Cache::get('menus:ver:global', 1) : 0;

        $authOnceKey = "auth:{$scopeKey}:{$userId}:{$userVer}:{$globalVer}:{$menuGlobalVer}";

        $quote = null;
        if ($request->routeIs('login', 'register', 'password.*', 'two-factor.*', 'verification.*')) {
            [$message, $author] = str(Inspiring::quotes()->random())->explode('-');
            $quote = ['message' => trim($message), 'author' => trim($author)];
        }

        $locale = (string) $request->attributes->get('locale', app()->getLocale());
        $currency = (string) $request->attributes->get('currency', 'IDR');
        $exchangeRate = $this->exchangeRateService->getUsdToIdrRate();

        return [
            ...parent::share($request),
            'name' => $publicSetting['title'] ?? null,
            'locale' => $locale,
            'currency' => $currency,
            'exchange_rate' => [
                'usd_to_idr' => $exchangeRate['usd_to_idr'],
                'source' => $exchangeRate['source'],
                'mode' => $exchangeRate['mode'],
                'updated_at' => $exchangeRate['updated_at'],
            ],
            'quote' => $quote,
            'auth' => Inertia::once(function () use ($user, $isCmsScope, $globalVer) {
                if (! $user) {
                    return [
                        'user' => null,
                        'menus' => [],
                    ];
                }

                $cacheKey = $globalVer > 1
                    ? "auth:user:{$user->id}:v{$globalVer}"
                    : "auth:user:{$user->id}";

                $cachedAuth = Cache::remember($cacheKey, 600, function () use ($user) {
                    $user->loadMissing('roles.permissions', 'permissions');
                    $primaryRole = $user->roles->first();

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'avatar' => $user->avatar,
                        'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                        'roles' => $user->getRoleNames()->values()->all(),
                        'primary_role_id' => $primaryRole?->id,
                    ];
                });

                $primaryRoleId = is_array($cachedAuth) && array_key_exists('primary_role_id', $cachedAuth)
                    ? $cachedAuth['primary_role_id']
                    : $user->roles()->value('id');

                $excludedKeys = $isCmsScope
                    ? ['primary_role_id' => true]
                    : ['primary_role_id' => true, 'permissions' => true];

                $authUser = is_array($cachedAuth)
                    ? array_diff_key($cachedAuth, $excludedKeys)
                    : null;

                $menus = ($isCmsScope && $primaryRoleId)
                    ? Cache::remember('menus:role:'.$primaryRoleId, 600, function () use ($primaryRoleId) {
                        return Menu::query()
                            ->select(['id', 'role_id', 'name', 'url', 'icon', 'active_pattern', 'order'])
                            ->with([
                                'subMenu' => fn ($q) => $q->select(['id', 'menu_id', 'name', 'url', 'active_pattern', 'order']),
                            ])
                            ->where('role_id', $primaryRoleId)
                            ->orderBy('order', 'asc')
                            ->get()
                            ->map(fn (Menu $menu) => [
                                'name' => $menu->name,
                                'url' => $menu->url,
                                'icon' => $menu->icon,
                                'active_pattern' => $menu->active_pattern,
                                'sub_menu' => $menu->subMenu
                                    ->map(fn ($sub) => [
                                        'name' => $sub->name,
                                        'url' => $sub->url,
                                        'active_pattern' => $sub->active_pattern,
                                    ])
                                    ->values()
                                    ->all(),
                            ])
                            ->values()
                            ->all();
                    })
                    : [];

                return [
                    'user' => $authUser,
                    'menus' => $menus,
                ];
            })->as($authOnceKey),
            'setting' => $publicSetting,
            'app_url' => config('app.url'),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'turnstile' => Inertia::once(fn () => [
                'site_key' => filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'))
                    ? config('services.turnstile.site_key')
                    : null,
            ]),
            'features' => Inertia::once(fn () => [
                'google_oauth' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
                'ai_support' => filled(config('services.gemini.api_key')),
                'payment_gateway' => config('payment.gateway', 'midtrans'),
            ]),
        ];
    }
}
