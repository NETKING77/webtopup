<?php

use App\Actions\Cms\Order\Order\ValidatePaymentAction;
use App\Enums\PaymentStatusEnum;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\PPOB\PPOBProduct;
use App\Models\User;
use App\Models\Voucher\Voucher;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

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

it('stores manual payment proofs on private local disk and blocks unauthorized access', function () {
    Storage::fake('local');
    Storage::fake('public');

    $order = makeTestOrder(['payment' => ['driver' => 'manual']]);
    $uploadUrl = URL::temporarySignedRoute('transaction.update', now()->addHour(), ['order' => $order->reference]);

    $this->put($uploadUrl, [
        'image' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertRedirect();

    $media = $order->payment->fresh()->getFirstMedia('image');

    expect($media)->not->toBeNull()
        ->and($media->disk)->toBe('local');

    // Unauthenticated unsigned request to private proof route is forbidden
    $this->get(route('transaction.proof', ['order' => $order->reference]))
        ->assertForbidden();

    // Non-owner authenticated customer cannot read another customer's payment proof
    $otherCustomer = User::factory()->create();
    $otherCustomer->assignRole('user');
    $this->actingAs($otherCustomer)
        ->get(route('transaction.proof', ['order' => $order->reference]))
        ->assertForbidden();

    // Non-owner customer cannot access CMS payment proof route either
    $this->actingAs($otherCustomer)
        ->get(route('cms.order.payment-proof', ['payment' => $order->payment->id]))
        ->assertForbidden();

    // Valid temporary signed URL streams the proof image
    $signedProofUrl = URL::temporarySignedRoute('transaction.proof', now()->addHour(), ['order' => $order->reference]);
    $this->get($signedProofUrl)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // Verified CMS admin can view payment proof via CMS route
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)
        ->get(route('cms.order.payment-proof', ['payment' => $order->payment->id]))
        ->assertOk();
});

it('enforces MustVerifyEmail on CMS routes so unverified admins are redirected to email verification', function () {
    $unverifiedAdmin = User::factory()->unverified()->create();
    $unverifiedAdmin->assignRole('admin');

    $this->actingAs($unverifiedAdmin)
        ->get(route('cms.dashboard'))
        ->assertRedirect(route('verification.notice'));

    $verifiedAdmin = User::factory()->create();
    $verifiedAdmin->assignRole('admin');

    $this->actingAs($verifiedAdmin)
        ->get(route('cms.dashboard'))
        ->assertOk();
});

it('keeps dormant API v1 auth, role, and user endpoints unmounted and removed', function () {
    expect(file_exists(base_path('routes/api/v1/auth.php')))->toBeFalse()
        ->and(file_exists(base_path('routes/api/v1/role.php')))->toBeFalse()
        ->and(file_exists(base_path('routes/api/v1/user.php')))->toBeFalse()
        ->and(class_exists('App\\Http\\Controllers\\Api\\V1\\User\\UserController'))->toBeFalse();

    $this->postJson('/api/v1/auth/login', ['email' => 'a@b.com', 'password' => 'secret'])->assertNotFound();
    $this->getJson('/api/v1/users')->assertNotFound();
    $this->getJson('/api/v1/roles')->assertNotFound();
});

it('diagnoses bug: ValidatePaymentAction must not approve an expired or cancelled order', function () {
    $order = makeTestOrder([
        'payment_status' => PaymentStatusEnum::EXPIRED,
        'payment' => ['driver' => 'manual', 'expired_at' => now()->subHour()],
    ]);

    expect(fn () => app(ValidatePaymentAction::class)->handle($order, PaymentStatusEnum::SETTLEMENT->value))
        ->toThrow(Exception::class);

    expect($order->fresh()->payment_status)->toBe(PaymentStatusEnum::EXPIRED)
        ->and($order->payment->fresh()->paid_at)->toBeNull();
});

it('diagnoses bug: TransactionController::update must reject proof upload on expired/cancelled manual orders', function () {
    Storage::fake('local');

    $order = makeTestOrder([
        'payment_status' => PaymentStatusEnum::EXPIRED,
        'payment' => ['driver' => 'manual', 'expired_at' => now()->subHour()],
    ]);

    $url = URL::temporarySignedRoute('transaction.update', now()->addHour(), ['order' => $order->reference]);

    $this->put($url, [
        'image' => UploadedFile::fake()->image('late-proof.jpg'),
    ])->assertForbidden();
});

it('diagnoses bug: StoreTransactionAction must reject invalid/expired voucher codes instead of silently charging full price', function () {
    $category = PPOBCategory::create(['name' => 'Games', 'description' => 'Games', 'status' => true]);
    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'Free Fire',
        'provider' => 'digiflazz',
        'description' => 'FF',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);
    $product = PPOBProduct::create([
        'p_p_o_b_brand_id' => $brand->id,
        'name' => '100 Diamonds',
        'sku' => 'FF100',
        'provider' => 'digiflazz',
        'buy_price' => 10000,
        'sell_price' => 15000,
        'status' => true,
    ]);

    Voucher::create([
        'code' => 'EXPIREDVOUCHER',
        'name' => 'Expired',
        'type' => 'FIXED_AMOUNT',
        'fixed_amount' => 5000,
        'min_purchase_amount' => 0,
        'usage_limit' => 10,
        'used_count' => 0,
        'end_date' => now()->subDay(),
        'status' => true,
    ]);

    $this->post(route('checkout.store'), [
        'type' => 'id',
        'account_id' => '12345678',
        'product_id' => $product->id,
        'email' => 'buyer@example.com',
        'name' => 'Buyer',
        'phone' => '081234567890',
        'payment_type' => 'manual',
        'payment_method' => 'manual',
        'voucher_code' => 'EXPIREDVOUCHER',
    ])->assertSessionHasErrors('error');

    expect(Order::count())->toBe(0);
});

it('diagnoses bug: cms/management/users edit route must not return 500 when user has no role or missing sub-menu mismatch', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    // ArchiveOrderController::unarchiveAll requires update permission, not unauthenticated
    $this->post(route('cms.order.archives.unarchive-all'))->assertRedirect(route('login'));

    // Checking transaction lookup with an empty or non-string reference must not crash with 500
    $this->get(route('transaction.check', ['reference' => ['bad' => 'array']]))
        ->assertStatus(302);
});

it('diagnoses bug: non-string query parameters on CMS filter listings must not cause TypeError 500', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->get(route('cms.management.users.index', [
            'paginate' => 'not-a-number',
            'order' => ['bad'],
            'orderBy' => ['bad'],
            'search' => ['bad'],
            'searchBySpecific' => ['bad'],
        ]))
        ->assertOk();
});
