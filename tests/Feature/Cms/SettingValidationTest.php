<?php

use App\Models\Setting\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    Cache::forget('global:settings');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $role = Role::findOrCreate('superadmin', 'api');
    $viewPermission = Permission::findOrCreate('view'.Setting::class, 'api');
    $updatePermission = Permission::findOrCreate('update'.Setting::class, 'api');
    $role->givePermissionTo([$viewPermission, $updatePermission]);
});

dataset('settingImageFields', [
    'logo' => ['logo'],
    'icon' => ['icon'],
    'favicon' => ['favicon'],
    'footer logo' => ['footer_logo'],
    'manual transfer bank logo' => ['manual_transfer_bank_logo'],
    'maintenance image' => ['maintenance_image'],
]);

it('accepts setting image uploads up to 10MB', function (string $field) {
    Storage::fake('public');

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => [
                $field => UploadedFile::fake()->image("{$field}.gif")->size(10240),
            ],
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasNoErrors();

    expect(getSetting($field))->toStartWith('/storage/file/');
})->with('settingImageFields');

it('rejects setting image uploads larger than 10MB', function (string $field) {
    Storage::fake('public');

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => [
                $field => UploadedFile::fake()->image("{$field}.png")->size(10241),
            ],
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasErrors("value.{$field}");
})->with('settingImageFields');

it('preserves shared setting props alongside settingRecord on settings index page', function () {
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'logo' => '/storage/file/logo.gif',
            'icon' => '/storage/file/icon.png',
            'favicon' => '/storage/file/favicon.png',
            'footer_logo' => '/storage/file/footer_logo.png',
        ],
    ]);
    Cache::forget('global:settings');

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->get(route('cms.setting.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/setting/setting/Index')
            ->where('setting.title', 'GGStore')
            ->where('setting.logo', '/storage/file/logo.gif')
            ->where('setting.icon', '/storage/file/icon.png')
            ->where('setting.footer_logo', '/storage/file/footer_logo.png')
            ->where('settingRecord.value.icon', '/storage/file/icon.png')
            ->where('settingRecord.value.footer_logo', '/storage/file/footer_logo.png')
        );
});

it('shares footer_logo in public storefront inertia props', function () {
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'footer_logo' => '/storage/file/footer_logo.png',
        ],
    ]);
    Cache::forget('global:settings');

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('setting.footer_logo', '/storage/file/footer_logo.png')
        );
});

dataset('socialLinkFields', [
    'whatsapp' => ['social_whatsapp'],
    'instagram' => ['social_instagram'],
    'facebook' => ['social_facebook'],
    'x' => ['social_x'],
]);

it('saves and shares footer social links in storefront inertia props', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $socialLinks = [
        'social_whatsapp' => 'https://wa.me/6281234567890',
        'social_instagram' => 'https://instagram.com/ggstoreid',
        'social_facebook' => 'https://facebook.com/ggstoreid',
        'social_x' => 'https://x.com/ggstoreid',
    ];

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => $socialLinks,
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasNoErrors();

    foreach ($socialLinks as $key => $url) {
        expect(getSetting($key))->toBe($url);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('setting.social_whatsapp', $socialLinks['social_whatsapp'])
            ->where('setting.social_instagram', $socialLinks['social_instagram'])
            ->where('setting.social_facebook', $socialLinks['social_facebook'])
            ->where('setting.social_x', $socialLinks['social_x'])
        );
});

it('allows clearing footer social links while preserving other settings', function () {
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'social_whatsapp' => 'https://wa.me/6281234567890',
            'social_instagram' => 'https://instagram.com/ggstoreid',
        ],
    ]);
    Cache::forget('global:settings');

    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => [
                'social_whatsapp' => '',
                'social_instagram' => 'https://instagram.com/ggstore_new',
            ],
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasNoErrors();

    expect(getSetting('title'))->toBe('GGStore')
        ->and(getSetting('social_whatsapp'))->toBeNull()
        ->and(getSetting('social_instagram'))->toBe('https://instagram.com/ggstore_new');
});

it('rejects invalid or non-http footer social links', function (string $field) {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    foreach (['not-a-url', 'javascript:alert(1)', 'ftp://example.com'] as $invalidUrl) {
        $this->actingAs($superadmin)
            ->from(route('cms.setting.index'))
            ->put(route('cms.setting.save'), [
                'value' => [
                    $field => $invalidUrl,
                ],
            ])
            ->assertRedirect(route('cms.setting.index'))
            ->assertSessionHasErrors("value.{$field}");
    }
})->with('socialLinkFields');

it('saves cms_title separately from website title and shares both in inertia props', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.setting.index'))
        ->put(route('cms.setting.save'), [
            'value' => [
                'title' => '',
                'cms_title' => 'GGStore CMS',
            ],
        ])
        ->assertRedirect(route('cms.setting.index'))
        ->assertSessionHasNoErrors();

    expect(getSetting('title'))->toBeNull()
        ->and(getSetting('cms_title'))->toBe('GGStore CMS');

    $this->actingAs($superadmin)
        ->get(route('cms.setting.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('setting.title', null)
            ->where('setting.cms_title', 'GGStore CMS')
            ->where('settingRecord.value.cms_title', 'GGStore CMS')
        );

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('setting.title', null)
            ->where('setting.cms_title', 'GGStore CMS')
        );
});
