<?php

return [
    'api_key' => env('KASERA_API_KEY'),
    'merchant_id' => env('KASERA_MERCHANT_ID'),
    'webhook_secret' => env('KASERA_WEBHOOK_SECRET'),
    'is_production' => (bool) env('KASERA_IS_PRODUCTION', true),
    'base_url' => rtrim((string) env('KASERA_BASE_URL', 'https://pay.kasera.id/v1'), '/'),
    'signature_tolerance' => (int) env('KASERA_SIGNATURE_TOLERANCE', 300),
];
