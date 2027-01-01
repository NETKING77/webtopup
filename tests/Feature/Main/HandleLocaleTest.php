<?php

use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    $this->seed(SettingSeeder::class);
});

it('defaults locale to id and currency to IDR when no cookies are set', function () {
    $response = $this->get(route('home'))
        ->assertSuccessful();

    expect(app()->getLocale())->toBe('id')
        ->and(View::shared('locale'))->toBe('id')
        ->and(View::shared('currency'))->toBe('IDR');

    $response->assertSee('lang="id"', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'id')
            ->where('currency', 'IDR')
            ->has('exchange_rate.usd_to_idr')
        );
});

it('respects valid locale and currency cookies across combinations', function (string $locale, string $currency) {
    $response = $this->withUnencryptedCookies([
        'locale' => $locale,
        'currency' => $currency,
    ])
        ->get(route('home'))
        ->assertSuccessful();

    expect(app()->getLocale())->toBe($locale)
        ->and(View::shared('locale'))->toBe($locale)
        ->and(View::shared('currency'))->toBe($currency);

    $response->assertSee('lang="'.$locale.'"', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', $locale)
            ->where('currency', $currency)
        );
})->with([
    'id + IDR' => ['id', 'IDR'],
    'en + USD' => ['en', 'USD'],
    'en + IDR' => ['en', 'IDR'],
    'id + USD' => ['id', 'USD'],
]);

it('falls back to id and IDR when invalid cookies are provided', function () {
    $response = $this->withUnencryptedCookies([
        'locale' => 'jp',
        'currency' => 'EUR',
    ])
        ->get(route('home'))
        ->assertSuccessful();

    expect(app()->getLocale())->toBe('id')
        ->and(View::shared('locale'))->toBe('id')
        ->and(View::shared('currency'))->toBe('IDR');

    $response->assertSee('lang="id"', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'id')
            ->where('currency', 'IDR')
        );
});

it('returns localized storefront error messages based on locale cookie', function () {
    $this->withUnencryptedCookie('locale', 'en')
        ->from(route('transaction.check'))
        ->get(route('transaction.check', ['reference' => 'TRX-NON-EXISTENT']))
        ->assertRedirect(route('transaction.check'))
        ->assertSessionHasErrors([
            'reference' => 'No order was found with that reference number.',
        ]);

    $this->withUnencryptedCookie('locale', 'id')
        ->from(route('transaction.check'))
        ->get(route('transaction.check', ['reference' => 'TRX-NON-EXISTENT']))
        ->assertRedirect(route('transaction.check'))
        ->assertSessionHasErrors([
            'reference' => 'Pesanan dengan nomor referensi tersebut tidak ditemukan.',
        ]);
});
