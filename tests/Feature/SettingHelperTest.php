<?php

use App\Actions\Cms\Setting\Setting\SaveSettingAction;
use App\Models\Setting\Setting;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    Cache::forget('global:settings');
});

it('returns an empty set when no setting row exists yet', function () {
    expect(Setting::count())->toBe(0)
        ->and(getSetting())->toBe([])
        ->and(getSetting('title'))->toBeNull();
});

it('renders the home page on a freshly migrated database', function () {
    $this->get(route('home'))->assertOk();
});

it('reads a key once the setting row is seeded', function () {
    Setting::create(['value' => ['title' => 'TopupWok']]);

    expect(getSetting('title'))->toBe('TopupWok')
        ->and(getSetting('does-not-exist'))->toBeNull();
});

it('preserves existing logo, icon, favicon, and footer logo when saving settings without new uploads', function () {
    Setting::create([
        'value' => [
            'title' => 'GGStore.Id',
            'logo' => '/storage/logo_existing.png',
            'icon' => '/storage/icon_existing.png',
            'favicon' => '/storage/favicon_existing.svg',
            'footer_logo' => '/storage/footer_logo_existing.png',
        ],
    ]);

    app(SaveSettingAction::class)->handle([
        'value' => [
            'title' => 'GGStore Updated',
            'logo' => null,
            'icon' => '',
            'favicon' => null,
            'footer_logo' => '',
        ],
    ]);

    expect(getSetting('title'))->toBe('GGStore Updated')
        ->and(getSetting('logo'))->toBe('/storage/logo_existing.png')
        ->and(getSetting('icon'))->toBe('/storage/icon_existing.png')
        ->and(getSetting('favicon'))->toBe('/storage/favicon_existing.svg')
        ->and(getSetting('footer_logo'))->toBe('/storage/footer_logo_existing.png');
});

it('creates the setting row when saving settings on an empty table', function () {
    expect(Setting::count())->toBe(0);

    $saved = app(SaveSettingAction::class)->handle([
        'value' => [
            'title' => 'GGStore Fresh',
            'logo' => '/favicon.svg',
        ],
    ]);

    expect($saved)->toBeTrue()
        ->and(Setting::count())->toBe(1)
        ->and(getSetting('title'))->toBe('GGStore Fresh')
        ->and(getSetting('logo'))->toBe('/favicon.svg');
});
