<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Exchange Rate Configuration (USD -> IDR)
    |--------------------------------------------------------------------------
    */
    'default_mode' => env('CURRENCY_DEFAULT_MODE', 'auto'),
    'default_usd_rate' => (float) env('CURRENCY_DEFAULT_USD_RATE', 16000),
    'api_url' => env('CURRENCY_RATE_API_URL', 'https://open.er-api.com/v6/latest/USD'),
    'cache_ttl' => (int) env('CURRENCY_CACHE_TTL', 43200),
    'live_fetch' => (bool) env('CURRENCY_LIVE_FETCH', true),
];
