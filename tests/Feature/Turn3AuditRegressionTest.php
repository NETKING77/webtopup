<?php

use App\Actions\Cms\Order\GiftOrder\UpdateProgressAction as GiftUpdateProgressAction;
use App\Actions\Cms\Order\Order\ValidatePaymentAction;
use App\Actions\Cms\PPOB\ImportDigiflazz\SyncPPOBProductAction;
use App\Actions\Main\CheckVoucherAction;
use App\Enums\DigiflazzStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\SupportConversationStatusEnum;
use App\Jobs\SubmitOrderToProvider;
use App\Models\Account\Account;
use App\Models\Order\Order;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\PPOB\PPOBProduct;
use App\Models\Support\SupportConversation;
use App\Models\User;
use App\Models\Voucher\Voucher;
use App\Services\DigiflazzService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Triyatna\Digiflazz\Digiflazz;
use Triyatna\Digiflazz\Http\ResponseHandler;

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => false,
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
    ]);

    $this->seed(SettingSeeder::class);
    $this->seed(PermissionSeeder::class);

    Queue::fake();
    Mail::fake();
});

it('settles hyphenated Midtrans PAY-<hex> order_id without truncating on hyphen', function () {
    config(['midtrans.server_key' => 'test-midtrans-server-key']);

    $settleOrder = makeTestOrder([
        'payment_status' => PaymentStatusEnum::PENDING,
        'payment' => [
            'driver' => 'midtrans',
            'order_id' => 'PAY-abcdef123456',
            'amount' => 15000,
        ],
    ]);

    $grossAmount = '15000.00';
    $statusCode = '200';
    $signature = hash('sha512', 'PAY-abcdef123456'.$statusCode.$grossAmount.'test-midtrans-server-key');

    $this->postJson(route('api.v1.midtrans.callback'), [
        'order_id' => 'PAY-abcdef123456',
        'status_code' => $statusCode,
        'gross_amount' => $grossAmount,
        'signature_key' => $signature,
        'transaction_status' => 'settlement',
    ])->assertOk();

    expect($settleOrder->fresh()->payment_status)->toBe(PaymentStatusEnum::SETTLEMENT);
});

it('releases voucher usage when Midtrans callback reports expire', function () {
    config(['midtrans.server_key' => 'test-midtrans-server-key']);

    $voucher = Voucher::create([
        'code' => 'MIDTRANS10',
        'name' => 'Midtrans Test Voucher',
        'type' => 'FIXED_AMOUNT',
        'fixed_amount' => 1000,
        'min_purchase_amount' => 0,
        'usage_limit' => 5,
        'used_count' => 1,
        'status' => true,
    ]);

    $expireOrder = makeTestOrder([
        'payment_status' => PaymentStatusEnum::PENDING,
        'payment' => [
            'driver' => 'midtrans',
            'order_id' => 'PAY-999988887777',
            'amount' => 15000,
        ],
    ]);

    $expireOrder->voucherUse()->create([
        'voucher_id' => $voucher->id,
        'before_amount' => 15000,
        'discount_amount' => 1000,
        'after_amount' => 14000,
    ]);

    $grossAmount = '15000.00';
    $expireSig = hash('sha512', 'PAY-999988887777'.'202'.$grossAmount.'test-midtrans-server-key');
    $this->postJson(route('api.v1.midtrans.callback'), [
        'order_id' => 'PAY-999988887777',
        'status_code' => '202',
        'gross_amount' => $grossAmount,
        'signature_key' => $expireSig,
        'transaction_status' => 'expire',
    ])->assertOk();

    expect($expireOrder->fresh()->payment_status)->toBe(PaymentStatusEnum::EXPIRED)
        ->and($voucher->fresh()->used_count)->toBe(0);
});

it('releases voucher usage when CMS rejects manual payment', function () {
    $voucher = Voucher::create([
        'code' => 'REJECTME',
        'name' => 'Reject Voucher',
        'type' => 'FIXED_AMOUNT',
        'fixed_amount' => 2000,
        'min_purchase_amount' => 0,
        'usage_limit' => 5,
        'used_count' => 2,
        'status' => true,
    ]);

    $manualOrder = makeTestOrder([
        'payment_status' => PaymentStatusEnum::PENDING,
        'payment' => ['driver' => 'manual'],
    ]);
    $manualOrder->voucherUse()->create([
        'voucher_id' => $voucher->id,
        'before_amount' => 15000,
        'discount_amount' => 2000,
        'after_amount' => 13000,
    ]);

    app(ValidatePaymentAction::class)->handle($manualOrder, PaymentStatusEnum::DENY->value);

    expect($manualOrder->fresh()->payment_status)->toBe(PaymentStatusEnum::DENY)
        ->and($voucher->fresh()->used_count)->toBe(1);
});

it('releases voucher usage when Kasera callback expires payment', function () {
    $voucher = Voucher::create([
        'code' => 'KASERAEXP',
        'name' => 'Kasera Voucher',
        'type' => 'FIXED_AMOUNT',
        'fixed_amount' => 2000,
        'min_purchase_amount' => 0,
        'usage_limit' => 5,
        'used_count' => 1,
        'status' => true,
    ]);

    config(['kasera.webhook_secret' => 'kasera-secret-key']);
    $kaseraOrder = makeTestOrder([
        'payment_status' => PaymentStatusEnum::PENDING,
        'payment' => [
            'driver' => 'kasera',
            'order_id' => 'PAY-kasera123',
            'amount' => 15000,
        ],
    ]);
    $kaseraOrder->voucherUse()->create([
        'voucher_id' => $voucher->id,
        'before_amount' => 15000,
        'discount_amount' => 2000,
        'after_amount' => 13000,
    ]);

    $body = json_encode([
        'type' => 'payment.expired',
        'data' => [
            'external_id' => 'PAY-kasera123',
            'status' => 'EXPIRED',
            'amount' => 15000,
        ],
    ]);
    $ts = time();
    $sig = hash_hmac('sha256', $ts.'.'.$body, 'kasera-secret-key');

    $this->call(
        'POST',
        route('api.v1.kasera.callback'),
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_KASERA_SIGNATURE_V1' => "t={$ts},v1={$sig}",
        ],
        $body,
    )->assertOk();

    expect($kaseraOrder->fresh()->payment_status)->toBe(PaymentStatusEnum::EXPIRED)
        ->and($voucher->fresh()->used_count)->toBe(0);
});

it('handles Digiflazz HTTP-200 failure, pending, and success responses in SubmitOrderToProvider', function () {
    $order = makeTestOrder([
        'payment_status' => PaymentStatusEnum::SETTLEMENT,
        'topup_status' => DigiflazzStatusEnum::PENDING,
        'product' => ['provider' => 'digiflazz', 'sku' => 'ML86'],
    ]);

    $makeResponse = function (array $data, bool $failed = false): ResponseHandler {
        $mock = Mockery::mock(ResponseHandler::class);
        $mock->shouldReceive('get')->andReturnUsing(fn (string $key) => $data[$key] ?? null);
        $mock->shouldReceive('isFailed')->andReturn($failed);
        $mock->shouldReceive('getMessage')->andReturn($data['message'] ?? null);

        return $mock;
    };

    Digiflazz::shouldReceive('createPrepaidTransaction')
        ->once()
        ->andReturn($makeResponse([
            'rc' => '40',
            'status' => 'Gagal',
            'message' => 'Saldo tidak cukup',
        ], true));

    expect(fn () => (new SubmitOrderToProvider($order->id))->handle())
        ->toThrow(RuntimeException::class, 'Digiflazz rejected transaction');

    Digiflazz::shouldReceive('createPrepaidTransaction')
        ->once()
        ->andReturn($makeResponse([
            'rc' => '03',
            'status' => 'Pending',
            'message' => 'Transaksi Pending',
        ]));

    (new SubmitOrderToProvider($order->id))->handle();
    expect($order->fresh()->topup_status)->toBe(DigiflazzStatusEnum::ON_PROGRESS);

    Digiflazz::shouldReceive('createPrepaidTransaction')
        ->once()
        ->andReturn($makeResponse([
            'rc' => '00',
            'status' => 'Sukses',
            'sn' => 'SN-987654321',
        ]));

    (new SubmitOrderToProvider($order->id))->handle();
    expect($order->fresh()->topup_status)->toBe(DigiflazzStatusEnum::SUCCESS)
        ->and($order->fresh()->sn)->toBe('SN-987654321');
});

it('computes rounded integer percentage voucher discounts consistently without float truncation', function () {
    $category = PPOBCategory::create(['name' => 'Games', 'description' => 'Games', 'status' => true]);
    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'Valorant',
        'provider' => 'digiflazz',
        'description' => 'Val',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);
    $product = PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => '125 VP',
        'sku' => 'VAL125',
        'provider' => 'digiflazz',
        'buy_price' => 12000,
        'sell_price' => 13333,
        'status' => true,
    ]);

    Voucher::create([
        'code' => 'PCT15',
        'name' => '15 Percent Off',
        'type' => 'PERCENTAGE',
        'percentage' => 15,
        'fixed_amount' => null,
        'max_discount_amount' => 50000,
        'min_purchase_amount' => 0,
        'usage_limit' => 10,
        'used_count' => 0,
        'status' => true,
    ]);

    $check = app(CheckVoucherAction::class)->handle([
        'voucher_code' => 'PCT15',
        'amount' => 13333,
    ]);
    expect($check['discount_amount'])->toBe(2000)
        ->and($check['valid'])->toBeTrue();

    $this->post(route('checkout.store'), [
        'type' => 'id',
        'account_id' => '99887766',
        'product_id' => $product->id,
        'email' => 'val@example.com',
        'name' => 'Val Buyer',
        'phone' => '081234567890',
        'payment_type' => 'manual',
        'payment_method' => 'manual',
        'voucher_code' => 'PCT15',
    ])->assertRedirect();

    $order = Order::firstOrFail();
    expect($order->discount_amount)->toBe(2000)
        ->and($order->total_amount)->toBe(11333);
});

it('prevents PII leakage on public transaction check and survives null email on transaction show', function () {
    Cache::forget('transactions:latest:public');

    $order = makeTestOrder([
        'name' => 'Budi Santoso',
        'email' => null,
        'phone' => '081234567890',
        'sn' => 'SECRET-SN-999999',
        'submited' => [
            'account_id' => '12345678',
            'server_id' => '2052',
            'admin_account_ign' => 'AdminSuperSecret',
            'gift_send' => false,
        ],
        'payment' => [
            'driver' => 'manual',
            'order_id' => 'PAY-INTERNAL-123',
            'transaction_id' => 'TX-SECRET-456',
        ],
    ]);

    Account::create([
        'game' => 'mobilelegend',
        'uid' => '12345678',
        'server' => '2052',
        'username' => 'PlayerSecretNick',
    ]);

    $this->get(route('transaction.check'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/TransactionCheck')
            ->has('latestOrder', 1)
            ->missing('latestOrder.0.sn')
            ->missing('latestOrder.0.payment')
            ->missing('latestOrder.0.email')
            ->missing('latestOrder.0.phone')
            ->missing('latestOrder.0.name')
        );

    $signedUrl = URL::temporarySignedRoute('transaction.show', now()->addHour(), ['order' => $order->reference]);

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/TransactionShow')
            ->missing('order.media')
            ->missing('order.payment.media')
            ->missing('order.payment.order_id')
            ->missing('order.payment.transaction_id')
            ->where('order.email', null)
            ->where('mlAccountNickname', fn ($nick) => is_string($nick) && $nick !== 'PlayerSecretNick' && str_contains($nick, '*'))
            ->where('order.submited.admin_account_ign', fn ($ign) => is_string($ign) && $ign !== 'AdminSuperSecret' && str_contains($ign, '*'))
        );
});

it('does not poison storefront pagination cache with arbitrary query parameters', function () {
    $category = PPOBCategory::create(['name' => 'MOBA', 'description' => 'MOBA', 'status' => true]);
    for ($i = 1; $i <= 14; $i++) {
        PPOBBrand::create([
            'p_p_o_b_category_id' => $category->id,
            'name' => "Game {$i}",
            'provider' => 'digiflazz',
            'description' => "Desc {$i}",
            'featured' => false,
            'order' => $i,
            'status' => true,
        ]);
    }

    $this->get(route('home').'?evil=injected-xss-param')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/Home')
            ->where('brands.next_page_url', fn ($url) => is_string($url) && ! str_contains($url, 'evil'))
        );
});

it('returns signed detail_url on profile transactions that opens with 200 OK', function () {
    $customer = User::factory()->create();
    $customer->assignRole('user');

    $order = makeTestOrder([
        'user_id' => $customer->id,
        'payment' => ['driver' => 'manual'],
    ]);

    $response = $this->actingAs($customer)
        ->get(route('main.profile.index'))
        ->assertOk();

    $detailUrl = $response->inertiaProps('transactions.data.0.detail_url');
    expect($detailUrl)->toBeString()->toContain('signature=');

    $this->actingAs($customer)->get($detailUrl)->assertOk();
});

it('validates CheckGameAccountRequest strictly and rejects array inputs or missing MLBB server_id', function () {
    $category = PPOBCategory::create(['name' => 'MOBA', 'description' => 'MOBA', 'status' => true]);
    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'Mobile Legends',
        'provider' => 'digiflazz',
        'description' => 'MLBB',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);

    $this->postJson(route('check-game-account'), [
        'account_id' => ['bad' => 'array'],
        'slug' => $brand->slug,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['account_id']);

    $this->postJson(route('check-game-account'), [
        'account_id' => '12345678',
        'slug' => $brand->slug,
    ])->assertUnprocessable();
});

it('handles null submited and avoids leaking UploadedFile into submited JSON in UpdateProgressAction', function () {
    Storage::fake('public');

    $order = makeTestOrder([
        'submited' => null,
    ]);

    app(GiftUpdateProgressAction::class)->handle($order, [
        'admin_account_ign' => 'AdminGG',
        'admin_add_friend_proof' => UploadedFile::fake()->image('friend.jpg'),
    ]);

    $fresh = $order->fresh();
    expect($fresh->submited)->toBeArray()
        ->and($fresh->submited['admin_account_ign'])->toBe('AdminGG')
        ->and(array_key_exists('admin_add_friend_proof', $fresh->submited))->toBeFalse()
        ->and($fresh->getFirstMedia('admin_add_friend_proof'))->not->toBeNull();
});

it('accepts scalar payment_status filter on CMS order index and matches CANCEL under failed', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    makeTestOrder([
        'payment_status' => PaymentStatusEnum::CANCEL,
        'product' => ['provider' => 'digiflazz'],
    ]);

    $this->actingAs($admin)
        ->get(route('cms.order.orders.index', ['payment_status' => 'failed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('data.total', 1)
        );
});

it('preserves admin-edited product fields and computes rounded integer prices in SyncPPOBProductAction', function () {
    $category = PPOBCategory::create(['name' => 'Games', 'description' => 'Games', 'status' => true]);
    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'PUBG',
        'provider' => 'digiflazz',
        'description' => 'PUBG',
        'featured' => false,
        'order' => 1,
        'status' => true,
    ]);
    $existing = PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'sku' => 'PUBG60',
        'provider' => 'digiflazz',
        'name' => 'Custom Admin Title 60 UC',
        'description' => 'Custom Admin Desc',
        'buy_price' => 10000,
        'sell_price' => 12000,
        'status' => false,
    ]);

    $mock = Mockery::mock(DigiflazzService::class);
    $mock->shouldReceive('getPrepaidProducts')->once()->andReturn([
        [
            'category' => 'Games',
            'brand' => 'PUBG',
            'buyer_sku_code' => 'PUBG60',
            'product_name' => 'Raw Digiflazz Title',
            'price' => 11111,
        ],
        ['invalid' => 'entry'],
    ]);

    app(SyncPPOBProductAction::class, ['digiflazzService' => $mock])->handle();

    $fresh = $existing->fresh();
    expect($fresh->name)->toBe('Custom Admin Title 60 UC')
        ->and($fresh->description)->toBe('Custom Admin Desc')
        ->and((bool) $fresh->status)->toBeFalse()
        ->and($fresh->buy_price)->toBe(11111)
        ->and($fresh->sell_price)->toBe((int) round(11111 * 1.1));
});

it('closes authenticated user open conversation on SupportChatService reset', function () {
    $user = User::factory()->create();
    $user->assignRole('user');

    $this->actingAs($user)
        ->postJson(route('ai-support.escalate'))
        ->assertOk();

    $this->actingAs($user)
        ->postJson(route('ai-support.reset'))
        ->assertOk();

    $this->actingAs($user)
        ->getJson(route('ai-support.session'))
        ->assertOk()
        ->assertJsonPath('conversation', null);

    expect(SupportConversation::where('user_id', $user->id)->first()->status)
        ->toBe(SupportConversationStatusEnum::CLOSED);
});
