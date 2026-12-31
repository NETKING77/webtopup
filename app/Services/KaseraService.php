<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KaseraService
{
    public string $baseUrl;

    public function __construct(
        public ?string $apiKey = null,
        public ?string $merchantId = null,
        public ?string $webhookSecret = null,
        ?string $baseUrl = null,
    ) {
        $this->apiKey = $apiKey ?? config('kasera.api_key');
        $this->merchantId = $merchantId ?? config('kasera.merchant_id');
        $this->webhookSecret = $webhookSecret ?? config('kasera.webhook_secret');
        $this->baseUrl = rtrim((string) ($baseUrl ?? config('kasera.base_url', 'https://pay.kasera.id/v1')), '/');
    }

    /**
     * Map storefront payment method codes to Kasera Pay v1 method identifiers.
     */
    public function mapPaymentMethod(string $method): string
    {
        return match (strtolower($method)) {
            'qris' => 'qris',
            'bca', 'va_bca' => 'va_bca',
            'bni', 'va_bni' => 'va_bni',
            'bri', 'va_bri' => 'va_bri',
            'mandiri', 'va_mandiri' => 'va_mandiri',
            'permata', 'va_permata' => 'va_permata',
            'cimb', 'va_cimb' => 'va_cimb',
            default => throw new \Exception('Metode pembayaran Kasera tidak didukung: '.$method),
        };
    }

    /**
     * Create a transaction on Kasera Pay API v1 (POST /v1/transactions).
     *
     * @return array{
     *     successful: bool,
     *     transaction_id: ?string,
     *     account: ?string,
     *     checkout_url: ?string,
     *     expires_at: ?string,
     *     message: string
     * }
     */
    public function createTransaction(
        string $externalId,
        int $amount,
        string $method,
        string $description,
        string $customerName,
        ?string $customerEmail = null,
        ?string $returnUrl = null,
    ): array {
        if (empty($this->apiKey)) {
            return [
                'successful' => false,
                'transaction_id' => null,
                'account' => null,
                'checkout_url' => null,
                'expires_at' => null,
                'message' => 'Kasera API key is not configured',
            ];
        }

        $kaseraMethod = $this->mapPaymentMethod($method);

        $payload = [
            'amount' => $amount,
            'description' => $description,
            'external_id' => $externalId,
            'payment_methods' => [$kaseraMethod],
            'customer' => array_filter([
                'name' => $customerName,
                'email' => $customerEmail,
            ]),
        ];

        if ($returnUrl) {
            $payload['return_url'] = $returnUrl;
        }

        try {
            $response = Http::timeout(15)
                ->withToken($this->apiKey)
                ->withHeaders([
                    'Idempotency-Key' => $externalId,
                    'Accept' => 'application/json',
                ])
                ->post($this->baseUrl.'/transactions', $payload);
        } catch (\Throwable $e) {
            Log::warning('Kasera payment request failed', [
                'external_id' => $externalId,
                'error' => $e->getMessage(),
            ]);

            return [
                'successful' => false,
                'transaction_id' => null,
                'account' => null,
                'checkout_url' => null,
                'expires_at' => null,
                'message' => 'Payment gateway is temporarily unavailable.',
            ];
        }

        $json = $response->json() ?? [];
        $data = is_array($json['data'] ?? null) ? $json['data'] : $json;

        $paymentObj = is_array($data['payment'] ?? null) ? $data['payment'] : [];
        $checkoutUrl = $data['checkout_url'] ?? $paymentObj['redirect_url'] ?? $data['payment_url'] ?? null;

        $account = $kaseraMethod === 'qris'
            ? ($paymentObj['qr_string'] ?? $paymentObj['qr_url'] ?? $checkoutUrl)
            : ($paymentObj['payment_code'] ?? $paymentObj['va_number'] ?? $checkoutUrl);

        $transactionId = $data['id'] ?? $data['payment_request_id'] ?? null;
        $errorMessage = is_array($json['error'] ?? null)
            ? ($json['error']['message'] ?? null)
            : (is_string($json['error'] ?? null) ? $json['error'] : null);

        return [
            'successful' => $response->successful() && (! empty($account) || ! empty($checkoutUrl)),
            'transaction_id' => $transactionId,
            'account' => $account,
            'checkout_url' => $checkoutUrl,
            'expires_at' => $data['expires_at'] ?? null,
            'message' => $json['message'] ?? $errorMessage ?? 'Failed to create Kasera transaction',
        ];
    }

    /**
     * Verify Kasera-Signature-V1 header (format: "t=<unix_ts>,v1=<hmac_sha256_hex>").
     */
    public function validateSignature(?string $signatureHeader, string $rawBody, ?int $now = null): bool
    {
        if (empty($signatureHeader) || empty($this->webhookSecret)) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $signatureHeader) as $part) {
            $pieces = explode('=', trim($part), 2);
            if (count($pieces) !== 2) {
                continue;
            }

            [$key, $value] = $pieces;
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || empty($signatures)) {
            return false;
        }

        $tolerance = (int) config('kasera.signature_tolerance', 300);
        $currentTime = $now ?? time();

        if ($tolerance > 0 && abs($currentTime - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $this->webhookSecret);

        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
