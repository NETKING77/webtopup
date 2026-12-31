<?php

use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    $this->seed(SettingSeeder::class);

    $this->gameCategory = PPOBCategory::create([
        'name' => 'Games',
        'description' => 'Top up games',
        'status' => true,
    ]);

    $this->voucherCategory = PPOBCategory::create([
        'name' => 'Voucher Digital',
        'description' => 'Digital vouchers',
        'status' => true,
    ]);

    $this->inactiveCategory = PPOBCategory::create([
        'name' => 'Hidden Category',
        'description' => 'Inactive category',
        'status' => false,
    ]);

    $this->mlbb = PPOBBrand::create([
        'p_p_o_b_category_id' => $this->gameCategory->id,
        'name' => 'Mobile Legends',
        'provider' => 'digiflazz',
        'description' => 'MLBB diamonds',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);

    $this->valorant = PPOBBrand::create([
        'p_p_o_b_category_id' => $this->voucherCategory->id,
        'name' => 'Valorant Points',
        'provider' => 'digiflazz',
        'description' => 'Valorant VP',
        'featured' => false,
        'order' => 2,
        'status' => true,
    ]);

    $this->inactiveBrand = PPOBBrand::create([
        'p_p_o_b_category_id' => $this->gameCategory->id,
        'name' => 'Mobile Inactive',
        'provider' => 'digiflazz',
        'description' => 'Inactive brand',
        'featured' => false,
        'order' => 3,
        'status' => false,
    ]);

    $this->brandInInactiveCategory = PPOBBrand::create([
        'p_p_o_b_category_id' => $this->inactiveCategory->id,
        'name' => 'Secret Title',
        'provider' => 'digiflazz',
        'description' => 'Brand in inactive category',
        'featured' => false,
        'order' => 4,
        'status' => true,
    ]);
});

it('returns matching active brands from the search endpoint by brand name', function () {
    $response = $this->getJson(route('brands.search', ['q' => 'mobile']))
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->mlbb->id)
        ->assertJsonPath('data.0.name', 'Mobile Legends')
        ->assertJsonPath('data.0.slug', $this->mlbb->slug)
        ->assertJsonPath('data.0.category.name', 'Games');

    expect($response->json('data.0'))->not->toHaveKeys(['provider', 'buy_price']);
});

it('returns matching active brands from the search endpoint by active category name', function () {
    $this->getJson(route('brands.search', ['q' => 'voucher']))
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->valorant->id);

    $this->getJson(route('brands.search', ['q' => 'Hidden Category']))
        ->assertSuccessful()
        ->assertJsonCount(0, 'data');
});

it('returns an empty list for blank or malformed search queries', function () {
    $this->getJson(route('brands.search'))
        ->assertSuccessful()
        ->assertExactJson(['data' => []]);

    $this->getJson(route('brands.search', ['q' => '   ']))
        ->assertSuccessful()
        ->assertExactJson(['data' => []]);

    $this->getJson(route('brands.search').'?q[]=mobile')
        ->assertSuccessful()
        ->assertExactJson(['data' => []]);
});

it('limits live search results to eight active brands ordered by order', function () {
    foreach (range(1, 10) as $index) {
        PPOBBrand::create([
            'p_p_o_b_category_id' => $this->gameCategory->id,
            'name' => sprintf('Arena Quest %02d', $index),
            'provider' => 'digiflazz',
            'featured' => false,
            'order' => $index,
            'status' => true,
        ]);
    }

    $response = $this->getJson(route('brands.search', ['q' => 'Arena Quest']))
        ->assertSuccessful()
        ->assertJsonCount(8, 'data');

    expect($response->json('data.0.name'))->toBe('Arena Quest 01')
        ->and($response->json('data.7.name'))->toBe('Arena Quest 08');
});

it('filters home brands by search query and survives malformed search params', function () {
    $this->get(route('home', ['search' => 'mobile']))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/Home')
            ->where('search', 'mobile')
            ->has('brands.data', 1)
            ->where('brands.data.0.name', 'Mobile Legends')
        );

    $this->get(route('home').'?search[]=mobile')
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/Home')
            ->where('search', '')
            ->has('brands.data', 3)
        );
});
