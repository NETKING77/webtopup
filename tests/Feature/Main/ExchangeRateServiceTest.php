<?php

use App\Models\Setting\Setting;
use App\Models\User;
use App\Services\ExchangeRateService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    Cache::forget('global:settings');
    Cache::forget(ExchangeRateService::CACHE_KEY);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $role = Role::findOrCreate('superadmin', 'api');
    $viewPermission = Permission::findOrCreate('view'.Setting::class, 'api');
    $updatePermission = Permission::findOrCreate('update'.Setting::class, 'api');
    $role->givePermissionTo([$viewPermission, $updatePermission]);
});

it('fetches and caches automatic USD to IDR rate when mode is auto', function () {
    config(['currency.live_fetch' => true]);
    Http::preventStrayRequests();
    Http::fake([
        'https://open.er-api.com/*' => Http::response([
            'result' => 'success',
            'rates' => ['IDR' => 16450.75],
        ], 200),
    ]);

    $service = app(ExchangeRateService::class);
    $first = $service->getUsdToIdrRate();
    $second = $service->getUsdToIdrRate();

    expect($first['usd_to_idr'])->toBe(16450.75)
        ->and($first['source'])->toBe('auto')
        ->and($first['mode'])->toBe('auto')
        ->and($second['usd_to_idr'])->toBe(16450.75);

    Http::assertSentCount(1);
});

it('falls back to manual CMS rate when external API fails in auto mode', function () {
    config(['currency.live_fetch' => true]);
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'currency_rate_mode' => 'auto',
            'currency_usd_rate' => 16250,
        ],
    ]);
    Cache::forget('global:settings');

    Http::preventStrayRequests();
    Http::fake([
        'https://open.er-api.com/*' => Http::response([], 503),
    ]);

    $service = app(ExchangeRateService::class);
    $first = $service->getUsdToIdrRate();
    $second = $service->getUsdToIdrRate();

    expect($first['usd_to_idr'])->toBe(16250.0)
        ->and($first['source'])->toBe('fallback')
        ->and($second['usd_to_idr'])->toBe(16250.0);

    // Failed state should be cached briefly so subsequent requests do not re-hit failing API
    Http::assertSentCount(1);
});

it('uses manual CMS rate without calling external API when mode is manual', function () {
    config(['currency.live_fetch' => true]);
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'currency_rate_mode' => 'manual',
            'currency_usd_rate' => 15800,
        ],
    ]);
    Cache::forget('global:settings');

    Http::preventStrayRequests();
    Http::fake();

    $service = app(ExchangeRateService::class);
    $result = $service->getUsdToIdrRate();

    expect($result['usd_to_idr'])->toBe(15800.0)
        ->and($result['source'])->toBe('manual')
        ->and($result['mode'])->toBe('manual');

    Http::assertNothingSent();
});

it('saves and validates currency rate settings in CMS and clears exchange rate cache', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => [
                'currency_rate_mode' => 'manual',
                'currency_usd_rate' => 16500,
            ],
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasNoErrors();

    expect(getSetting('currency_rate_mode'))->toBe('manual')
        ->and((float) getSetting('currency_usd_rate'))->toBe(16500.0);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('exchange_rate.usd_to_idr', 16500)
            ->where('exchange_rate.source', 'manual')
        );

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => [
                'currency_rate_mode' => 'invalid',
                'currency_usd_rate' => 50,
            ],
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasErrors(['value.currency_rate_mode', 'value.currency_usd_rate']);
});

it('allows superadmin to refresh automatic exchange rate from CMS', function () {
    config(['currency.live_fetch' => true]);
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'currency_rate_mode' => 'auto',
            'currency_usd_rate' => 16000,
        ],
    ]);
    Cache::forget('global:settings');

    Http::preventStrayRequests();
    Http::fake([
        'https://open.er-api.com/*' => Http::response([
            'result' => 'success',
            'rates' => ['IDR' => 16789],
        ], 200),
    ]);

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->post(route('cms.setting.refresh-exchange-rate'))
        ->assertRedirect(route('cms.setting.index'));

    $cached = Cache::get(ExchangeRateService::CACHE_KEY);
    expect($cached['rate'] ?? null)->toBe(16789.0);
});
