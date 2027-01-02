<?php

use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $role = Role::findOrCreate('superadmin', 'api');
    $role->givePermissionTo([
        Permission::findOrCreate('view'.PPOBBrand::class, 'api'),
        Permission::findOrCreate('create'.PPOBBrand::class, 'api'),
        Permission::findOrCreate('update'.PPOBBrand::class, 'api'),
    ]);

    $this->superadmin = User::factory()->create();
    $this->superadmin->assignRole('superadmin');

    $this->category = PPOBCategory::create([
        'name' => 'Topup Game',
        'slug' => 'topup-game',
        'status' => true,
    ]);
});

it('stores separate cover image, square thumbnail, and trending background for a brand', function () {
    Storage::fake(config('media-library.disk_name', 'public'));

    $this->actingAs($this->superadmin)
        ->from(route('cms.ppob.brands.index'))
        ->post(route('cms.ppob.brands.store'), [
            'p_p_o_b_category_id' => $this->category->id,
            'name' => 'Mobile Legends',
            'provider' => 'digiflazz',
            'description' => 'Topup MLBB',
            'featured' => true,
            'order' => 1,
            'status' => true,
            'image' => UploadedFile::fake()->image('cover.png', 400, 600),
            'thumbnail' => UploadedFile::fake()->image('thumb.png', 400, 400),
            'trending_background' => UploadedFile::fake()->image('trending-bg.png', 800, 300),
        ])
        ->assertRedirect(route('cms.ppob.brands.index'))
        ->assertSessionHasNoErrors();

    $brand = PPOBBrand::where('name', 'Mobile Legends')->firstOrFail();

    $imageUrl = $brand->getFirstMediaUrl('image');
    $thumbnailUrl = $brand->getFirstMediaUrl('thumbnail');
    $trendingBgUrl = $brand->getFirstMediaUrl('trending_background');

    expect($imageUrl)->not->toBeEmpty()
        ->and($thumbnailUrl)->not->toBeEmpty()
        ->and($trendingBgUrl)->not->toBeEmpty()
        ->and($thumbnailUrl)->not->toBe($imageUrl)
        ->and($trendingBgUrl)->not->toBe($imageUrl);

    $this->actingAs($this->superadmin)
        ->get(route('cms.ppob.brands.edit', $brand))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.image', $imageUrl)
            ->where('brand.thumbnail', $thumbnailUrl)
            ->where('brand.trending_background', $trendingBgUrl)
        );

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('featured_brands.0.image', $imageUrl)
            ->where('featured_brands.0.thumbnail', $thumbnailUrl)
            ->where('featured_brands.0.trending_background', $trendingBgUrl)
        );

    $this->get(route('product.show', $brand))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('brand.image', $imageUrl)
            ->where('brand.thumbnail', $thumbnailUrl)
            ->where('brand.trending_background', $trendingBgUrl)
        );

    $this->getJson(route('brands.search', ['q' => 'Mobile']))
        ->assertOk()
        ->assertJsonPath('data.0.image', $thumbnailUrl);
});

it('updates and removes brand thumbnail and trending background without deleting cover image', function () {
    Storage::fake(config('media-library.disk_name', 'public'));

    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $this->category->id,
        'name' => 'Free Fire',
        'provider' => 'digiflazz',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);

    $brand->addMedia(UploadedFile::fake()->image('cover.png', 400, 600))->toMediaCollection('image');
    $brand->addMedia(UploadedFile::fake()->image('thumb.png', 400, 400))->toMediaCollection('thumbnail');
    $brand->addMedia(UploadedFile::fake()->image('bg.png', 800, 300))->toMediaCollection('trending_background');

    $this->actingAs($this->superadmin)
        ->from(route('cms.ppob.brands.index'))
        ->put(route('cms.ppob.brands.update', $brand), [
            'p_p_o_b_category_id' => $this->category->id,
            'name' => 'Free Fire',
            'provider' => 'digiflazz',
            'featured' => true,
            'order' => 1,
            'status' => true,
            'remove_thumbnail' => true,
            'remove_trending_background' => true,
        ])
        ->assertRedirect(route('cms.ppob.brands.index'))
        ->assertSessionHasNoErrors();

    $brand->refresh();

    expect($brand->getFirstMediaUrl('image'))->not->toBeEmpty()
        ->and($brand->getFirstMediaUrl('thumbnail'))->toBe('')
        ->and($brand->getFirstMediaUrl('trending_background'))->toBe('');
});

it('rejects oversized thumbnail and trending background uploads', function (string $field) {
    Storage::fake(config('media-library.disk_name', 'public'));

    $this->actingAs($this->superadmin)
        ->from(route('cms.ppob.brands.index'))
        ->post(route('cms.ppob.brands.store'), [
            'p_p_o_b_category_id' => $this->category->id,
            'name' => 'Valorant',
            'provider' => 'digiflazz',
            'featured' => false,
            'order' => 1,
            'status' => true,
            $field => UploadedFile::fake()->image("{$field}.png")->size(5121),
        ])
        ->assertRedirect(route('cms.ppob.brands.index'))
        ->assertSessionHasErrors($field);
})->with([
    'thumbnail' => ['thumbnail'],
    'trending_background' => ['trending_background'],
]);
