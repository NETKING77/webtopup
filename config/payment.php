<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Active Automatic Payment Gateway
    |--------------------------------------------------------------------------
    |
    | Supported: "midtrans", "kasera"
    |
    */
    'gateway' => env('PAYMENT_GATEWAY', 'midtrans'),
];
