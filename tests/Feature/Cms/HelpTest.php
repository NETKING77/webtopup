<?php

use App\Models\Setting\Setting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    Cache::forget('global:settings');
    $this->seed(PermissionSeeder::class);
});

it('redirects guests away from cms help', function () {
    $this->get(route('cms.help.index'))
        ->assertRedirect(route('login'));
});

it('forbids regular users from accessing cms help', function () {
    $user = User::factory()->create();
    $user->assignRole('user');

    $this->actingAs($user)
        ->get(route('cms.help.index'))
        ->assertForbidden();
});

it('allows admin to view cms help without superadmin guides or technical tools', function () {
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'email' => 'support@ggstore.id',
            'phone' => '+62 812-0000-0000',
            'cs' => 'https://wa.me/6281200000000',
            'admin_help' => [
                'pic_name' => 'Andri',
                'pic_role' => 'Owner',
                'pic_phone' => '081234567890',
                'pic_email' => 'owner@ggstore.id',
                'operational_hours' => '09.00 - 22.00 WIB',
                'team_notes' => 'Cek mutasi sebelum validasi transfer manual.',
            ],
        ],
    ]);
    Cache::forget('global:settings');

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('cms.help.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/help/Index')
            ->where('isSuperadmin', false)
            ->where('storeSupport.title', 'GGStore')
            ->where('storeSupport.email', 'support@ggstore.id')
            ->where('storeSupport.phone', '+62 812-0000-0000')
            ->where('storeSupport.cs', 'https://wa.me/6281200000000')
            ->where('internalSupport.pic_name', 'Andri')
            ->where('internalSupport.team_notes', 'Cek mutasi sebelum validasi transfer manual.')
            ->where('technicalTools', [])
            ->has('guides', 5)
            ->where('guides', fn ($guides) => collect($guides)->every(fn ($guide) => $guide['superadmin_only'] === false))
        );
});

it('allows superadmin to view cms help with superadmin guides and technical tools', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->get(route('cms.help.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/help/Index')
            ->where('isSuperadmin', true)
            ->has('technicalTools', 2)
            ->where('technicalTools.0.url', route('cms.logs'))
            ->where('technicalTools.1.url', route('cms.setting.index'))
            ->has('guides', 8)
            ->where('guides', fn ($guides) => collect($guides)->contains(fn ($guide) => $guide['id'] === 'application-logs'))
        );
});

it('allows superadmin to update internal support notes without overwriting other settings or leaking to storefront', function () {
    Setting::create([
        'value' => [
            'title' => 'GGStore',
            'email' => 'cs@ggstore.id',
            'cs' => 'https://wa.me/6281234567890',
        ],
    ]);
    Cache::forget('global:settings');

    $superadmin = User::factory()->create(['name' => 'Owner Utama']);
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.help.index'))
        ->put(route('cms.help.internal-notes.update'), [
            'pic_name' => 'Andri Teknis',
            'pic_role' => 'Owner & Teknis',
            'pic_phone' => '+62 812-3456-7890',
            'pic_email' => 'teknis@ggstore.id',
            'operational_hours' => 'Senin-Minggu, 08.00-22.00 WIB',
            'team_notes' => "1. Selalu cek mutasi rekening.\n2. Eskalasi ke PIC bila callback terlambat > 5 menit.",
        ])
        ->assertRedirect(route('cms.help.index'))
        ->assertSessionHasNoErrors();

    $setting = Setting::first();

    expect($setting?->value['title'])->toBe('GGStore')
        ->and($setting?->value['email'])->toBe('cs@ggstore.id')
        ->and($setting?->value['admin_help']['pic_name'])->toBe('Andri Teknis')
        ->and($setting?->value['admin_help']['pic_role'])->toBe('Owner & Teknis')
        ->and($setting?->value['admin_help']['pic_phone'])->toBe('+62 812-3456-7890')
        ->and($setting?->value['admin_help']['pic_email'])->toBe('teknis@ggstore.id')
        ->and($setting?->value['admin_help']['operational_hours'])->toBe('Senin-Minggu, 08.00-22.00 WIB')
        ->and($setting?->value['admin_help']['updated_by'])->toBe('Owner Utama')
        ->and($setting?->value['admin_help']['updated_at'])->not->toBeEmpty();

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('setting.title', 'GGStore')
            ->missing('setting.admin_help')
        );
});

it('forbids admin from updating internal support notes', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->from(route('cms.help.index'))
        ->put(route('cms.help.internal-notes.update'), [
            'pic_name' => 'Unauthorized Edit',
        ])
        ->assertForbidden();

    expect(Setting::first())->toBeNull();
});

it('validates internal support fields when updated by superadmin', function (array $payload, string $errorField) {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->from(route('cms.help.index'))
        ->put(route('cms.help.internal-notes.update'), $payload)
        ->assertRedirect(route('cms.help.index'))
        ->assertSessionHasErrors($errorField);
})->with([
    'invalid email' => [['pic_email' => 'bukan-email'], 'pic_email'],
    'invalid phone characters' => [['pic_phone' => 'javascript:alert(1)'], 'pic_phone'],
    'team notes too long' => [['team_notes' => str_repeat('a', 5001)], 'team_notes'],
]);
