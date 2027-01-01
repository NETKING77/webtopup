<?php

use App\Enums\PaymentStatusEnum;
use App\Models\Order\Order;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\PPOB\PPOBProduct;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Str;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('cms.dashboard'));
    $response->assertRedirect(route('login'));
});

test('admins can visit the dashboard', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin);

    $response = $this->get(route('cms.dashboard'));
    $response->assertSuccessful();
});

test('regular users cannot visit the dashboard', function () {
    $this->seed(PermissionSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('user');

    $this->actingAs($user);

    $response = $this->get(route('cms.dashboard'));
    $response->assertForbidden();
});

test('dashboard provides zeroed analytics structure when there are no orders', function () {
    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->get(route('cms.dashboard'));
    $response->assertSuccessful();

    $page = $response->viewData('page');
    $analytics = $page['props']['analytics'];

    expect($analytics['currentYear'])->toBe(now()->year)
        ->and($analytics['previousYear'])->toBe(now()->year - 1)
        ->and($analytics['monthly']['cur'])->toHaveCount(12)
        ->and($analytics['monthly']['prev'])->toHaveCount(12)
        ->and(array_sum($analytics['monthly']['cur']))->toBe(0)
        ->and($analytics['heatmap'])->toHaveCount(4)
        ->and($analytics['heatmap'][0])->toHaveCount(7)
        ->and($analytics['weeklyManual'])->toHaveCount(4)
        ->and($analytics['dailyActivity'])->toHaveCount(10);
});

test('dashboard aggregates monthly revenue and 28-day activity heatmap for gift and manual orders', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 14, 30, 0, config('app.timezone')));

    try {
        $this->seed(SettingSeeder::class);
        $this->seed(PermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $category = PPOBCategory::create([
            'name' => 'Gift Games',
            'description' => 'Desc',
            'status' => true,
        ]);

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
            'sku' => 'GIFT-ANA-1',
            'provider' => 'gift',
            'buy_price' => 40000,
            'sell_price' => 50000,
            'status' => true,
        ]);

        $digiflazzProduct = PPOBProduct::create([
            'p_p_o_b_brand_id' => $brand->id,
            'name' => 'Auto Topup',
            'sku' => 'DIGI-ANA-1',
            'provider' => 'digiflazz',
            'buy_price' => 90000,
            'sell_price' => 100000,
            'status' => true,
        ]);

        $createOrder = function (
            PPOBProduct $product,
            int $amount,
            Carbon $createdAt,
            ?Carbon $paidAt,
            string $driver = 'manual',
        ): Order {
            $order = new Order([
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
                'payment_status' => $paidAt ? PaymentStatusEnum::SETTLEMENT->value : PaymentStatusEnum::PENDING->value,
                'topup_status' => 0,
            ]);
            $order->created_at = $createdAt;
            $order->updated_at = $createdAt;
            $order->save();

            $order->payment()->create([
                'driver' => $driver,
                'order_id' => Str::uuid()->toString(),
                'payment_type' => 'bank_transfer',
                'channel' => 'bca',
                'expired_at' => $createdAt->copy()->addHours(24),
                'paid_at' => $paidAt,
                'amount' => $amount,
            ]);

            return $order;
        };

        // Current year June (index 5) paid gift order on Monday 14:30 (col 0, row 2)
        $createOrder($giftProduct, 50000, now()->copy(), now()->copy());
        // Current year June (index 5) second paid gift order on Monday 13:00 (col 0, row 2)
        $createOrder($giftProduct, 75000, now()->copy()->subHour(), now()->copy()->subHour());
        // Previous year March (index 2) paid gift order
        $prevDate = Carbon::create(2025, 3, 10, 10, 0, 0, config('app.timezone'));
        $createOrder($giftProduct, 60000, $prevDate, $prevDate);
        // Excluded from monthly revenue: paid digiflazz order
        $createOrder($digiflazzProduct, 200000, now()->copy(), now()->copy(), 'midtrans');
        // Excluded from monthly revenue: unpaid gift order (still counted in heatmap & manual weekly trend)
        $createOrder($giftProduct, 45000, now()->copy()->subDays(2), null);

        $response = $this->actingAs($admin)->get(route('cms.dashboard'));
        $response->assertSuccessful();

        $analytics = $response->viewData('page')['props']['analytics'];

        expect($analytics['currentYear'])->toBe(2026)
            ->and($analytics['previousYear'])->toBe(2025)
            ->and($analytics['currentMonthIndex'])->toBe(5)
            ->and($analytics['monthly']['cur'][5])->toBe(125000)
            ->and($analytics['monthly']['ordersCur'][5])->toBe(2)
            ->and($analytics['monthly']['prev'][2])->toBe(60000)
            ->and($analytics['monthly']['ordersPrev'][2])->toBe(1)
            ->and($analytics['heatmap'][2][0])->toBe(2)
            ->and($analytics['weeklyManual'][3])->toBe(3)
            ->and($analytics['dailyActivity'][9])->toBe(2);
    } finally {
        Carbon::setTestNow();
    }
});
