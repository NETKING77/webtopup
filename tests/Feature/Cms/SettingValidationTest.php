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
