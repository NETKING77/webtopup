<?php

use App\Actions\Cms\Management\User\UpdateUserAction;
use App\Enums\PaymentStatusEnum;
use App\Enums\SupportConversationStatusEnum;
use App\Models\Menu\Menu;
use App\Models\Order\Order;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\PPOB\PPOBProduct;
use App\Models\Support\SupportConversation;
use App\Models\User;
use App\Traits\WithGetFilterData;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

/**
 * Collect SQL strings executed during the callback.
 *
 * @return array<int, string>
 */
function executedQueries(Closure $callback): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    $callback();

    $queries = array_map(
        static fn (array $entry): string => strtolower($entry['query']),
        DB::getQueryLog(),
    );

    DB::disableQueryLog();

    return $queries;
}

it('avoids category media N+1 queries and skips database category lookup on warm home filter', function () {
    $this->seed(SettingSeeder::class);

    $categories = collect(range(1, 5))->map(fn (int $i) => PPOBCategory::create([
        'name' => "Category {$i}",
        'description' => "Description {$i}",
        'status' => true,
    ]));

    PPOBBrand::create([
        'p_p_o_b_category_id' => $categories->first()->id,
        'name' => 'Mobile Legends',
        'provider' => 'digiflazz',
        'description' => 'MLBB',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);

    $coldQueries = executedQueries(fn () => $this->get(route('home'))->assertSuccessful());
    $categoryMediaQueries = array_filter(
        $coldQueries,
        static fn (string $sql): bool => str_contains($sql, 'from "media"') && str_contains($sql, 'p_p_o_b_category') || str_contains($sql, 'from `media`') && str_contains($sql, 'p_p_o_b_category'),
    );

    // At most 1 eager-loaded media query across all 5 categories (no N+1)
    expect(count($categoryMediaQueries))->toBeLessThanOrEqual(1);

    // Filtering by a cached active category should not query p_p_o_b_categories by slug
    $targetSlug = $categories->first()->slug;
    $filteredQueries = executedQueries(fn () => $this->get(route('home', ['category' => $targetSlug]))->assertSuccessful());
    $categorySlugQueries = array_filter(
        $filteredQueries,
        static fn (string $sql): bool => str_contains($sql, 'p_p_o_b_categories') && str_contains($sql, 'slug'),
    );

    expect($categorySlugQueries)->toBeEmpty();

    // Second visit with the same category filter serves both categories and brands from cache
    $warmFilteredQueries = executedQueries(fn () => $this->get(route('home', ['category' => $targetSlug]))->assertSuccessful());
    $warmCatalogQueries = array_filter(
        $warmFilteredQueries,
        static fn (string $sql): bool => str_contains($sql, 'p_p_o_b_categories') || str_contains($sql, 'p_p_o_b_brands'),
    );

    expect($warmCatalogQueries)->toBeEmpty();
});

it('caches authenticated user primary role and invalidates cache on user update', function () {
    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create(['name' => 'Original Admin']);
    $admin->assignRole('admin');

    $this->actingAs($admin);

    // Warm all caches
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.name', 'Original Admin')
            ->missing('auth.user.primary_role_id')
        );

    // Warm visit must not hit roles or model_has_roles tables
    $warmQueries = executedQueries(fn () => $this->get(route('home'))->assertSuccessful());
    $roleQueries = array_filter(
        $warmQueries,
        static fn (string $sql): bool => str_contains($sql, 'roles') || str_contains($sql, 'model_has_roles'),
    );

    expect($roleQueries)->toBeEmpty();

    // Updating user via UpdateUserAction invalidates cached auth user immediately
    app(UpdateUserAction::class)->handle($admin, ['name' => 'Updated Admin']);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.name', 'Updated Admin')
        );
});

it('skips LIKE clauses when WithGetFilterData search term is empty', function () {
    PPOBCategory::create(['name' => 'Alpha Games', 'description' => 'First', 'status' => true]);
    PPOBCategory::create(['name' => 'Target Voucher', 'description' => 'Second', 'status' => true]);

    $filterable = new class
    {
        use WithGetFilterData;
    };

    $emptySearchQueries = executedQueries(function () use ($filterable) {
        $result = $filterable->getDataWithFilter(
            model: PPOBCategory::query(),
            searchBy: ['name', 'description'],
            s: '',
        );

        expect($result->total())->toBe(2);
    });

    $likeQueries = array_filter(
        $emptySearchQueries,
        static fn (string $sql): bool => str_contains($sql, ' like '),
    );

    expect($likeQueries)->toBeEmpty();

    $filtered = $filterable->getDataWithFilter(
        model: PPOBCategory::query(),
        searchBy: ['name', 'description'],
        s: 'Target',
    );

    expect($filtered->total())->toBe(1)
        ->and($filtered->items()[0]->name)->toBe('Target Voucher');
});

it('computes dashboard revenue via SQL aggregate and eager-loads payment media without N+1', function () {
    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $category = PPOBCategory::create(['name' => 'Gift Games', 'description' => 'Desc', 'status' => true]);
    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'MLBB Gift',
        'provider' => 'gift',
        'description' => 'Gift',
        'order' => 1,
        'status' => true,
    ]);

    $giftProduct = PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => 'Skin Gift',
        'sku' => 'GIFT-1',
        'provider' => 'gift',
        'buy_price' => 40000,
        'sell_price' => 50000,
        'status' => true,
    ]);

    $manualProduct = PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => 'Manual Pack',
        'sku' => 'MANUAL-1',
        'provider' => 'manual_topup',
        'buy_price' => 60000,
        'sell_price' => 75000,
        'status' => true,
    ]);

    $digiflazzProduct = PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => 'Auto Pack',
        'sku' => 'DIGI-1',
        'provider' => 'digiflazz',
        'buy_price' => 180000,
        'sell_price' => 200000,
        'status' => true,
    ]);

    $createOrder = function (PPOBProduct $product, int $amount, int $paymentStatus, ?Carbon $paidAt): Order {
        $order = Order::create([
            'p_p_o_b_brand_id' => $product->p_p_o_b_brand_id,
            'p_p_o_b_product_id' => $product->id,
            'reference' => 'TRX-'.Str::upper(Str::random(10)),
            'ref_number' => random_int(1, 1_000_000_000),
            'name' => 'Customer',
            'email' => 'cust@example.com',
            'phone' => '08123456789',
            'submited' => ['gift_send' => false],
            'amount' => $amount,
            'fee' => 0,
            'total_amount' => $amount,
            'payment_status' => $paymentStatus,
            'topup_status' => 0,
        ]);

        $order->payment()->create([
            'driver' => 'manual',
            'order_id' => Str::uuid()->toString(),
            'payment_type' => 'bank_transfer',
            'channel' => 'bca',
            'expired_at' => now()->addHours(24),
            'paid_at' => $paidAt,
            'amount' => $amount,
        ]);

        return $order;
    };

    // Included in gift/manual_topup revenue: 50,000 + 75,000 = 125,000
    $createOrder($giftProduct, 50000, PaymentStatusEnum::SETTLEMENT->value, now());
    $createOrder($manualProduct, 75000, PaymentStatusEnum::SETTLEMENT->value, now());

    // Excluded from revenue: unpaid gift order + paid digiflazz order
    $createOrder($giftProduct, 99000, PaymentStatusEnum::PENDING->value, null);
    $createOrder($digiflazzProduct, 200000, PaymentStatusEnum::SETTLEMENT->value, now());

    // Additional pending manual orders to verify no media N+1 on ordersPaymentReview
    $createOrder($giftProduct, 30000, PaymentStatusEnum::PENDING->value, null);
    $createOrder($giftProduct, 40000, PaymentStatusEnum::PENDING->value, null);

    $this->actingAs($admin);

    // Initial visit establishes the Inertia asset version
    $initialResponse = $this->get(route('cms.dashboard'))->assertSuccessful();
    $inertiaVersion = $initialResponse->viewData('page')['version'] ?? inertia()->getVersion();

    // Fetch deferred stats prop
    $this->get(route('cms.dashboard'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $inertiaVersion,
        'X-Inertia-Partial-Component' => 'Dashboard',
        'X-Inertia-Partial-Data' => 'stats',
    ])->assertSuccessful()
        ->assertJsonPath('props.stats.revenue', 125000)
        ->assertJsonPath('props.stats.paymentReview', 3);

    // Fetch deferred ordersPaymentReview prop and ensure media is eager-loaded (<= 1 query)
    $reviewQueries = executedQueries(function () use ($inertiaVersion) {
        $this->get(route('cms.dashboard'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $inertiaVersion,
            'X-Inertia-Partial-Component' => 'Dashboard',
            'X-Inertia-Partial-Data' => 'ordersPaymentReview',
        ])->assertSuccessful()
            ->assertJsonCount(3, 'props.ordersPaymentReview');
    });

    $mediaQueries = array_filter(
        $reviewQueries,
        static fn (string $sql): bool => str_contains($sql, 'from "media"') || str_contains($sql, 'from `media`'),
    );

    expect(count($mediaQueries))->toBeLessThanOrEqual(1);
});

it('caches the public latest orders list on the transaction check page', function () {
    $this->seed(SettingSeeder::class);
    makeTestOrder();

    Cache::forget('transactions:latest:public');

    $coldQueries = executedQueries(fn () => $this->get(route('transaction.check'))->assertSuccessful());
    $warmQueries = executedQueries(fn () => $this->get(route('transaction.check'))->assertSuccessful());

    expect(count($warmQueries))->toBeLessThan(count($coldQueries))
        ->and(Cache::has('transactions:latest:public'))->toBeTrue();
});

it('strips private templates and legal html from shared settings and scopes menus to CMS', function () {
    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $roleId = $admin->roles()->value('id');

    Menu::create([
        'role_id' => $roleId,
        'name' => 'Dasbor',
        'url' => '/cms/dashboard',
        'icon' => 'LayoutGrid',
        'order' => 1,
        'active_pattern' => '/cms/dashboard',
        'status' => true,
    ]);

    $this->actingAs($admin);

    // Public storefront omits private templates, heavy legal pages, CMS menus, and user permissions
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('setting.template_checkout')
            ->missing('setting.privacy_policy')
            ->missing('setting.terms')
            ->missing('auth.user.permissions')
            ->where('auth.menus', [])
            ->where('quote', null)
        );

    // Dedicated content pages pass their legal HTML explicitly
    $this->get(route('privacy-policy'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->has('privacyPolicy'));

    $this->get(route('terms'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page->has('terms'));

    // CMS routes include slimmed menus, permissions, and onceProps metadata for SPA navigations
    $cmsResponse = $this->get(route('cms.dashboard'))->assertSuccessful();
    $cmsResponse->assertInertia(fn (Assert $page) => $page
        ->has('auth.user.permissions')
        ->has('auth.menus', 1)
        ->missing('auth.menus.0.created_at')
        ->has('stats')
        ->has('ordersWaiting')
        ->has('ordersNotProcessed')
        ->has('ordersPaymentReview')
    );

    $pageData = $cmsResponse->viewData('page');
    $onceKeys = array_keys($pageData['onceProps'] ?? []);
    expect($onceKeys)->not->toBeEmpty();

    // Subsequent Inertia navigation sending X-Inertia-Except-Once-Props omits auth/features/turnstile
    $this->get(route('cms.dashboard'), [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $pageData['version'],
        'X-Inertia-Except-Once-Props' => implode(',', $onceKeys),
    ])->assertSuccessful()
        ->assertJsonMissingPath('props.auth')
        ->assertJsonMissingPath('props.features')
        ->assertJsonMissingPath('props.turnstile');
});

it('loads the support chat admin inbox in a single feed pass without duplicate aggregate queries', function () {
    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $conversation = SupportConversation::create([
        'session_token' => 'perf-single-pass-token',
        'customer_name' => 'Pelanggan Uji',
        'status' => SupportConversationStatusEnum::WAITING_CS,
        'unread_for_admin' => 1,
        'last_message_at' => now(),
    ]);

    $this->actingAs($admin);

    $queries = executedQueries(function () use ($conversation) {
        $this->get(route('cms.support.chats.index'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialSelectedConversation.id', $conversation->id)
                ->where('initialSelectedConversation.unread_for_admin', 0)
            );
    });

    $groupByQueries = array_filter(
        $queries,
        static fn (string $sql): bool => str_contains($sql, 'support_conversations') && str_contains($sql, 'group by'),
    );

    expect(count($groupByQueries))->toBe(1);
});
