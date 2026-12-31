<?php

namespace App\Actions\Api\V1\Callback;

use App\Enums\PaymentStatusEnum;
use App\Jobs\SubmitOrderToProvider;
use App\Mail\PaymentFailed;
use App\Mail\PaymentSuccess;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use App\Services\MidtransService;
use App\Services\VodaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class HandleMidtransCallbackAction
{
    public function __construct(
        public readonly MidtransService $midtransService,
        public readonly VodaService $vodaService,
    ) {}

    public function handle(array $payload)
    {
        $this->assertPayload($payload);

        // Validate signature key
        if (! $this->midtransService->validateSignature(
            $payload['order_id'],
            $payload['status_code'],
            $payload['gross_amount'],
            $payload['signature_key'],
        )) {
            throw new \Exception('Invalid signature key', 403);
        }

        Log::info('Midtrans Callback Received', [
            'order_id' => $payload['order_id'],
            'transaction_status' => $payload['transaction_status'],
        ]);

        // Match exact order_id first (supports PAY-<hex>); fallback to legacy hyphenated suffix only if needed.
        $rawOrderId = (string) $payload['order_id'];
        $legacyOrderId = str_starts_with($rawOrderId, 'PAY-') ? $rawOrderId : explode('-', $rawOrderId)[0];

        $outcome = null;
        $order = null;

        $payment = DB::transaction(function () use ($payload, $rawOrderId, $legacyOrderId, &$outcome, &$order) {
            $payment = Payment::where('driver', 'midtrans')
                ->where(function ($query) use ($rawOrderId, $legacyOrderId) {
                    $query->where('order_id', $rawOrderId);
                    if ($legacyOrderId !== $rawOrderId) {
                        $query->orWhere('order_id', $legacyOrderId);
                    }
                })
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                throw new \Exception('Transaction not found', 404);
            }

            // Idempotent: a repeated settlement/capture callback is acknowledged
            // without reprocessing, so Midtrans retries never cause double work.
            if ($payment->paid_at) {
                return $payment;
            }

            $order = $this->resolveOrder($payment);

            // Prevent late callbacks from resurrecting or re-notifying terminal orders.
            if ($order && $order->payment_status !== PaymentStatusEnum::PENDING) {
                return $payment;
            }

            $transactionStatus = $payload['transaction_status'];
            $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));

            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                if ((int) round((float) $payload['gross_amount']) !== (int) $payment->amount) {
                    throw new \Exception('Gross amount mismatch', 400);
                }

                $payment->update(['paid_at' => now()]);

                $order?->update(['payment_status' => PaymentStatusEnum::SETTLEMENT]);

                $outcome = 'settled';
            } elseif (
                in_array($transactionStatus, ['deny', 'expire', 'cancel'], true)
                || ($transactionStatus === 'capture' && $fraudStatus === 'deny')
            ) {
                $payment->update(['expired_at' => $payment->expired_at ?? now()]);

                $mappedStatus = match ($transactionStatus) {
                    'expire' => PaymentStatusEnum::EXPIRED,
                    'cancel' => PaymentStatusEnum::CANCEL,
                    default => PaymentStatusEnum::DENY,
                };

                $order?->update(['payment_status' => $mappedStatus]);
                $order?->releaseVoucherUsage();

                $outcome = 'denied';
            }

            return $payment;
        });

        // Side effects run after the transaction has committed.
        if ($order instanceof Order) {
            if ($outcome === 'settled') {
                $this->sendOrderNotification($order, true);

                // Send to the supplier outside the HTTP request so a slow or
                // failing upstream never blocks the callback.
                SubmitOrderToProvider::dispatch($order->id);
            } elseif ($outcome === 'denied') {
                $this->sendOrderNotification($order, false);
            }
        }

        return $payment;
    }

    protected function assertPayload(array $payload): void
    {
        $required = ['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'];

        foreach ($required as $key) {
            if (! array_key_exists($key, $payload)) {
                throw new \Exception('Invalid callback payload', 400);
            }
        }
    }

    protected function resolveOrder(Payment $payment): ?Order
    {
        if ($payment->payable_type !== Order::class) {
            return null;
        }

        return $payment->payable;
    }

    protected function sendOrderNotification(Order $order, bool $isSuccess): void
    {
        if ($isSuccess) {
            $message = (string) (getSetting('template_payment_confirmation') ?? '');
        } else {
            $message = (string) (getSetting('template_payment_rejected') ?? '');
        }
        $message = str_replace('{customer_name}', (string) ($order->name ?? ''), $message);
        $message = str_replace('{order_id}', (string) ($order->reference ?? ''), $message);
        $message = str_replace('{app_name}', (string) config('app.name'), $message);
        $message = str_replace('{link}', transactionUrl($order), $message);
        $message = str_replace('{cs_link}', (string) (getSetting('cs') ?? ''), $message);

        // Send message via email
        $isError = false;
        if ($order->email) {
            try {
                Mail::to($order->email)->send(
                    $isSuccess ? new PaymentSuccess($order) : new PaymentFailed($order)
                );
            } catch (\Throwable $e) {
                $isError = true;
                Log::error('Failed to send Midtrans callback email', [
                    'reference' => $order->reference,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $order->notifications()->create([
            'provider' => 'email',
            'title' => 'Payment '.($isSuccess ? 'Confirmed' : 'Rejected'),
            'content' => $message,
            'error' => $isError,
        ]);
    }
}
