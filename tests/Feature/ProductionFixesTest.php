<?php

use App\Actions\Cms\Order\Order\ValidatePaymentAction;
use App\Actions\Cms\Setting\Setting\SaveSettingAction;
use App\Enums\DigiflazzStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Jobs\SubmitOrderToProvider;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\PPOB\PPOBProduct;
use App\Models\User;
use App\Services\GameProService;
use App\Services\MidtransService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => false,
        'midtrans.server_key' => 'test-server-key',
        'digiflazz.webhook_secret' => 'test-df-secret',
    ]);

    $this->seed(SettingSeeder::class);

    Queue::fake();
    Mail::fake();
});

it('uses single-colon basic auth and supports mandiri and permata in MidtransService', function () {
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/charge' => Http::sequence()
            ->push([
                'status_code' => '201',
                'transaction_id' => 'tx-mandiri',
                'bill_key' => '991234567890',
                'biller_code' => '70012',
            ], 200)
            ->push([
                'status_code' => '201',
                'transaction_id' => 'tx-permata',
                'permata_va_number' => '8562000012345678',
            ], 200)
            ->push([
                'status_code' => '401',
                'status_message' => 'Unknown Merchant server_key',
            ], 200),
    ]);

    $service = new MidtransService(serverKey: 'SB-Mid-server-abc', isProduction: false);

    $mandiri = $service->createBankTransfer('ORD-1', 50000, 'mandiri');
    expect($mandiri['successful'])->toBeTrue()
        ->and($mandiri['account'])->toBe('991234567890')
        ->and($mandiri['code'])->toBe('70012');

    $permata = $service->createBankTransfer('ORD-2', 50000, 'permata');
    expect($permata['successful'])->toBeTrue()
        ->and($permata['account'])->toBe('8562000012345678');

    $failed = $service->createBankTransfer('ORD-3', 50000, 'bca');
    expect($failed['successful'])->toBeFalse()
        ->and($failed['message'])->toBe('Unknown Merchant server_key');

    Http::assertSent(function ($request) {
        return $request->header('Authorization')[0] === 'Basic '.base64_encode('SB-Mid-server-abc:');
    });
});

it('keeps order in progress on digiflazz pending callback instead of marking failed', function () {
    $order = makeTestOrder([
        'payment_status' => PaymentStatusEnum::SETTLEMENT,
    ]);

    $payload = json_encode([
        'data' => [
            'ref_id' => $order->reference,
            'status' => 'Pending',
            'rc' => '03',
        ],
    ]);
    $signature = 'sha1='.hash_hmac('sha1', $payload, 'test-df-secret');

    $this->call(
        'POST',
        route('api.v1.digiflazz.callback'),
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE' => $signature],
        $payload,
    )->assertOk();

    expect($order->fresh()->topup_status)->toBe(DigiflazzStatusEnum::ON_PROGRESS);
    Mail::assertNothingSent();
});

it('processes midtrans expire callback after expiry', function () {
    $expiredOrder = makeTestOrder([
        'payment' => [
            'driver' => 'midtrans',
            'expired_at' => now()->subMinutes(10),
        ],
    ]);
    $payment = $expiredOrder->payment;
    $sig = hash('sha512', $payment->order_id.'202'.(string) $payment->amount.'test-server-key');

    $this->postJson(route('api.v1.midtrans.callback'), [
        'order_id' => $payment->order_id,
        'status_code' => '202',
        'gross_amount' => (string) $payment->amount,
        'transaction_status' => 'expire',
        'signature_key' => $sig,
    ])->assertOk();

    expect($expiredOrder->fresh()->payment_status)->toBe(PaymentStatusEnum::EXPIRED);
});

it('rejects midtrans settlement callback when gross amount mismatches', function () {
    $mismatchOrder = makeTestOrder(['payment' => ['driver' => 'midtrans']]);
    $mismatchPayment = $mismatchOrder->payment;
    $badSig = hash('sha512', $mismatchPayment->order_id.'200'.'100'.'test-server-key');

    $this->postJson(route('api.v1.midtrans.callback'), [
        'order_id' => $mismatchPayment->order_id,
        'status_code' => '200',
        'gross_amount' => '100',
        'transaction_status' => 'settlement',
        'signature_key' => $badSig,
    ])->assertStatus(400);

    expect($mismatchPayment->fresh()->paid_at)->toBeNull();
});

it('dispatches SubmitOrderToProvider when manually approving a digiflazz order', function () {
    $order = makeTestOrder();

    app(ValidatePaymentAction::class)->handle($order, PaymentStatusEnum::SETTLEMENT->value);

    expect($order->fresh()->payment_status)->toBe(PaymentStatusEnum::SETTLEMENT)
        ->and($order->payment->fresh()->paid_at)->not->toBeNull();

    Queue::assertPushed(SubmitOrderToProvider::class, 1);
});

it('does not crash SaveSettingAction when image values are existing strings', function () {
    $result = app(SaveSettingAction::class)->handle([
        'value' => [
            'title' => 'GGStore.Id',
            'logo' => '/favicon.svg',
            'manual_transfer_bank_logo' => '/images/MANDIRI.svg',
        ],
    ]);

    expect($result)->toBeTrue()
        ->and(getSetting('title'))->toBe('GGStore.Id');
});

it('does not cache failed GameProService responses', function () {
    Http::fake([
        'https://v1.apigames.id/*' => Http::sequence()
            ->push(['status' => 0, 'message' => 'Temporary failure'], 200)
            ->push(['status' => 1, 'message' => 'OK', 'data' => ['username' => 'PlayerOne']], 200),
    ]);

    Cache::flush();

    $service = new GameProService(apiUrl: 'https://v1.apigames.id', secretKey: 'sec', merchantId: 'M1');

    $first = $service->isIdValid('mobilelegend', '1234', '55555');
    $second = $service->isIdValid('mobilelegend', '1234', '55555');

    expect($first['status'])->toBeFalse()
        ->and($second['status'])->toBeTrue()
        ->and($second['data']['username'])->toBe('PlayerOne');
});

it('classifies ApiGames Unauthorized error_msg as service_unavailable and does not cache invalid responses', function () {
    Http::fake([
        'https://v1.apigames.id/*' => Http::sequence()
            ->push(['status' => 0, 'rc' => 500, 'error_msg' => 'Unauthorized'], 200)
            ->push(['status' => 1, 'message' => 'OK', 'data' => ['is_valid' => false, 'username' => '']], 200)
            ->push(['status' => 1, 'message' => 'OK', 'data' => ['is_valid' => true, 'username' => 'RealPlayer']], 200),
    ]);

    Cache::flush();

    $service = new GameProService(apiUrl: 'https://v1.apigames.id', secretKey: 'sec', merchantId: 'M1');

    $unauthorized = $service->isIdValid('mobilelegend', '8642', '663800596');
    $invalidPayload = $service->isIdValid('mobilelegend', '8642', '663800596');
    $valid = $service->isIdValid('mobilelegend', '8642', '663800596');

    expect($unauthorized['status'])->toBeFalse()
        ->and($unauthorized['error_type'])->toBe('service_unavailable')
        ->and($unauthorized['message'])->toBe('Unauthorized')
        ->and($invalidPayload['status'])->toBeFalse()
        ->and($invalidPayload['error_type'])->toBe('invalid_id')
        ->and($valid['status'])->toBeTrue()
        ->and($valid['data']['username'])->toBe('RealPlayer');
});

it('hides inactive products and returns 404 for inactive brands on storefront', function () {
    $category = PPOBCategory::create(['name' => 'Games', 'description' => 'Games', 'status' => true]);
    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'Valorant',
        'provider' => 'digiflazz',
        'description' => 'VP',
        'featured' => false,
        'order' => 1,
        'status' => true,
    ]);
    PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => 'Active VP',
        'sku' => 'VP1',
        'provider' => 'digiflazz',
        'buy_price' => 10000,
        'sell_price' => 12000,
        'status' => true,
    ]);
    PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => 'Inactive VP',
        'sku' => 'VP2',
        'provider' => 'digiflazz',
        'buy_price' => 10000,
        'sell_price' => 12000,
        'status' => false,
    ]);

    $this->get(route('product.show', $brand->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('brand.products', 1)
            ->where('brand.products.0.name', 'Active VP')
        );

    $inactiveBrand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'Hidden Game',
        'provider' => 'digiflazz',
        'description' => 'Hidden',
        'featured' => false,
        'order' => 2,
        'status' => false,
    ]);

    $this->get(route('product.show', $inactiveBrand->slug))->assertNotFound();
});

it('assigns the user role when registering on web if roles are seeded', function () {
    $this->seed(PermissionSeeder::class);

    $this->post(route('register.store'), [
        'name' => 'Customer Baru',
        'email' => 'customer@example.com',
        'phone' => '085642352531',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('after-login', absolute: false));

    $user = User::where('email', 'customer@example.com')->firstOrFail();
    expect($user->hasRole('user'))->toBeTrue();
});
