<?php

use App\Models\Order\Order;
use App\Models\Setting\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

function numberToCurrency($value)
{
    return number_format($value, 0, ',', '.');
}

function currencyToNumber($value)
{
    return (int) str_replace('.', '', $value);
}

function getSetting(?string $key = null)
{
    $hasRequest = app()->bound('request');

    if ($hasRequest && request()->attributes->has('_global_settings')) {
        $setting = request()->attributes->get('_global_settings');
    } else {
        $setting = Cache::remember('global:settings', 600, function () {
            return Setting::first()?->value ?? [];
        });

        if ($hasRequest) {
            request()->attributes->set('_global_settings', $setting);
        }
    }

    // If no key is provided, return the whole setting object
    if (is_null($key)) {
        return $setting;
    }

    return $setting[$key] ?? null;
}

function transactionUrl(Order|string $order): string
{
    $reference = $order instanceof Order ? $order->reference : $order;

    return URL::temporarySignedRoute('transaction.show', now()->addDays(7), ['order' => $reference]);
}

function transactionUpdateUrl(Order|string $order): string
{
    $reference = $order instanceof Order ? $order->reference : $order;

    return URL::temporarySignedRoute('transaction.update', now()->addHours(24), ['order' => $reference]);
}
