<?php

use App\Models\PPOB\PPOBBrand;
use App\Models\PPOB\PPOBCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('serves public storefront pages under the /id-id prefix', function () {
    $category = PPOBCategory::create([
        'name' => 'MOBA',
        'description' => 'MOBA games',
        'status' => true,
    ]);

    $brand = PPOBBrand::create([
        'p_p_o_b_category_id' => $category->id,
        'name' => 'Mobile Legends',
        'provider' => 'digiflazz',
        'description' => 'Top up Mobile Legends',
        'featured' => true,
        'order' => 1,
        'status' => true,
    ]);

    $customer = User::factory()->create();

    expect(route('home', absolute: false))->toBe('/id-id')
        ->and(route('privacy-policy', absolute: false))->toBe('/id-id/privacy-policy')
        ->and(route('terms', absolute: false))->toBe('/id-id/terms')
        ->and(route('product.show', $brand->slug, absolute: false))->toBe("/id-id/brand/{$brand->slug}")
        ->and(route('transaction.check', absolute: false))->toBe('/id-id/transaction')
        ->and(route('main.profile.index', absolute: false))->toBe('/id-id/profile');

    $this->get('/id-id')->assertOk();
    $this->get('/id-id/privacy-policy')->assertOk();
    $this->get('/id-id/terms')->assertOk();
    $this->get("/id-id/brand/{$brand->slug}")->assertOk();
    $this->get('/id-id/transaction')->assertOk();
    $this->actingAs($customer)->get('/id-id/profile')->assertOk();
});

it('redirects root and legacy storefront urls to /id-id while preserving query parameters', function () {
    $this->get('/')
        ->assertRedirect('/id-id');

    $this->get('/?category=moba&search=mobile')
        ->assertRedirect('/id-id?category=moba&search=mobile');

    $this->get('/privacy-policy')
        ->assertStatus(301)
        ->assertRedirect('/id-id/privacy-policy');

    $this->get('/terms')
        ->assertStatus(301)
        ->assertRedirect('/id-id/terms');

    $this->get('/brand/mobile-legends?ref=promo')
        ->assertStatus(301)
        ->assertRedirect('/id-id/brand/mobile-legends?ref=promo');

    $this->get('/transaction')
        ->assertStatus(301)
        ->assertRedirect('/id-id/transaction');

    $this->get('/transaction?reference=TRX-123')
        ->assertStatus(301)
        ->assertRedirect('/id-id/transaction?reference=TRX-123');

    $this->get('/profile')
        ->assertRedirect('/id-id/profile');
});

it('rejects unsigned legacy transaction urls and redirects valid legacy signed urls to /id-id without extending expiry', function () {
    $order = makeTestOrder();

    $this->get("/transaction/{$order->reference}")
        ->assertForbidden();

    $this->get("/transaction/{$order->reference}?expires=".(now()->addHour()->getTimestamp()).'&signature=tampered')
        ->assertForbidden();

    $expiresAt = now()->addHours(2)->startOfSecond();
    $legacySignedUrl = URL::temporarySignedRoute(
        'legacy.transaction.show',
        $expiresAt,
        ['order' => $order->reference],
    );

    $response = $this->get($legacySignedUrl);
    $response->assertRedirect();

    $location = (string) $response->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect(parse_url($location, PHP_URL_PATH))->toBe("/id-id/transaction/{$order->reference}")
        ->and($query['expires'] ?? null)->toBe((string) $expiresAt->getTimestamp())
        ->and($query['signature'] ?? null)->not->toBeEmpty();

    $this->get($location)->assertOk();
});

it('preserves security and compatibility for legacy signed payment proof and upload endpoints', function () {
    Storage::fake('local');

    $order = makeTestOrder();

    $this->put("/transaction/{$order->reference}", [
        'image' => UploadedFile::fake()->image('proof.jpg'),
    ])->assertForbidden();

    $legacyUpdateUrl = URL::temporarySignedRoute(
        'legacy.transaction.update',
        now()->addHour(),
        ['order' => $order->reference],
    );

    $this->put($legacyUpdateUrl, [
        'image' => UploadedFile::fake()->image('proof.jpg'),
    ])->assertRedirect();

    expect($order->payment->fresh()->getMedia('image'))->toHaveCount(1);

    $this->get("/transaction/{$order->reference}/proof")
        ->assertForbidden();

    $legacyProofUrl = URL::temporarySignedRoute(
        'legacy.transaction.proof',
        now()->addHour(),
        ['order' => $order->reference],
    );

    $this->get($legacyProofUrl)->assertOk();
});

it('keeps auth, cms, settings, oauth, and api routes outside the /id-id prefix', function () {
    expect(route('login', absolute: false))->toBe('/login')
        ->and(route('register', absolute: false))->toBe('/register')
        ->and(route('cms.dashboard', absolute: false))->toBe('/cms/dashboard')
        ->and(route('auth.google.callback', absolute: false))->toBe('/auth/google/callback')
        ->and(route('profile.edit', absolute: false))->toBe('/settings/profile')
        ->and(route('api.v1.midtrans.callback', absolute: false))->toBe('/api/v1/midtrans/callback')
        ->and(route('api.v1.kasera.callback', absolute: false))->toBe('/api/v1/kasera/callback')
        ->and(route('api.v1.digiflazz.callback', absolute: false))->toBe('/api/v1/digiflazz/callback');
});
