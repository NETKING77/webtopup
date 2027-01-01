<?php

use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\View;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);

    $this->seed(SettingSeeder::class);
});

it('defaults appearance to dark when no appearance cookie is set', function () {
    $response = $this->get(route('home'))
        ->assertSuccessful();

    expect(View::shared('appearance'))->toBe('dark');
    $response->assertSee('class="dark"', false);
});

it('respects explicit light and system appearance cookies', function (string $mode, bool $hasDarkClass) {
    $response = $this->withUnencryptedCookie('appearance', $mode)
        ->get(route('home'))
        ->assertSuccessful();

    expect(View::shared('appearance'))->toBe($mode);

    if ($hasDarkClass) {
        $response->assertSee('class="dark"', false);
    } else {
        $response->assertDontSee('class="dark"', false);
    }
})->with([
    'light mode' => ['light', false],
    'dark mode' => ['dark', true],
    'system mode' => ['system', false],
]);

it('falls back to dark when an invalid appearance cookie is provided', function () {
    $response = $this->withUnencryptedCookie('appearance', 'invalid-theme')
        ->get(route('home'))
        ->assertSuccessful();

    expect(View::shared('appearance'))->toBe('dark');
    $response->assertSee('class="dark"', false);
});
