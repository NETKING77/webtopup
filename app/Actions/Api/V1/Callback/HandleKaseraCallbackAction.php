<?php

namespace App\Actions\Api\V1\Callback;

use App\Enums\PaymentStatusEnum;
use App\Jobs\SubmitOrderToProvider;
use App\Mail\PaymentFailed;
use App\Mail\PaymentSuccess;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use App\Services\KaseraService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class HandleKaseraCallbackAction
{
    public function __construct(
        public readonly KaseraService $kaseraService,
    ) {}

    /**
     * Handle incoming Kasera Pay webhook.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(?string $signatureHeader, string $rawBody, array $payload): Payment
    {
        if (! $this->kaseraService->validateSignature($signatureHeader, $rawBody)) {
            throw new \Exception('Invalid Kasera signature', 403);
        }

        $eventType = (string) ($payload['type'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $externalId = (string) ($data['external_id'] ?? $data['order_id'] ?? '');

        if ($eventType === '' || $externalId === '') {
            throw new \Exception('Invalid Kasera callback payload', 400);
        }

        Log::info('Kasera Callback Received', [
            'event_id' => $payload['id'] ?? null,
            'type' => $eventType,
            'external_id' => $externalId,
            'status' => $data['status'] ?? null,
        ]);

        $outcome = null;
        $order = null;

        $payment = DB::transaction(function () use ($eventType, $data, $externalId, &$outcome, &$order) {
            $payment = Payment::where('order_id', $externalId)
                ->where('driver', 'kasera')
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                throw new \Exception('Transaction not found', 404);
            }

            // Idempotent: ignore duplicate callbacks for already-paid payments.
            if ($payment->paid_at) {
                return $payment;
            }

            $order = $this->resolveOrder($payment);

            // Prevent late callbacks from resurrecting or re-notifying terminal orders.
            if ($order && $order->payment_status !== PaymentStatusEnum::PENDING) {
                return $payment;
            }

            $status = strtolower((string) ($data['status'] ?? ''));

            if ($eventType === 'payment.paid' || $status === 'succeeded' || $status === 'paid') {
                if (! isset($data['amount']) || ! is_numeric($data['amount']) || (int) round((float) $data['amount']) !== (int) $payment->amount) {
                    throw new \Exception('Amount mismatch', 400);
                }

                $payment->update(['paid_at' => now()]);

                $order?->update(['payment_status' => PaymentStatusEnum::SETTLEMENT]);

                $outcome = 'settled';
            } elseif (in_array($eventType, ['payment.expired', 'payment.failed', 'payment.cancelled'], true)
                || in_array($status, ['expired', 'failed', 'cancelled'], true)
            ) {
                $payment->update(['expired_at' => $payment->expired_at ?? now()]);

                $mappedStatus = match (true) {
                    $eventType === 'payment.expired' || $status === 'expired' => PaymentStatusEnum::EXPIRED,
                    $eventType === 'payment.cancelled' || $status === 'cancelled' => PaymentStatusEnum::CANCEL,
                    default => PaymentStatusEnum::DENY,
                };

                $order?->update(['payment_status' => $mappedStatus]);
                $order?->releaseVoucherUsage();

                $outcome = 'denied';
            }

            return $payment;
        });

        if ($order instanceof Order) {
            if ($outcome === 'settled') {
                $this->sendOrderNotification($order, true);
                SubmitOrderToProvider::dispatch($order->id);
            } elseif ($outcome === 'denied') {
                $this->sendOrderNotification($order, false);
            }
        }

        return $payment;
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
        $templateKey = $isSuccess ? 'template_payment_confirmation' : 'template_payment_rejected';
        $message = (string) (getSetting($templateKey) ?? '');
        $message = str_replace('{customer_name}', (string) $order->name, $message);
        $message = str_replace('{order_id}', (string) $order->reference, $message);
        $message = str_replace('{app_name}', (string) config('app.name'), $message);
        $message = str_replace('{link}', transactionUrl($order), $message);
        $message = str_replace('{cs_link}', (string) (getSetting('cs') ?? ''), $message);

        $isError = false;
        if ($order->email) {
            try {
                Mail::to($order->email)->send(
                    $isSuccess ? new PaymentSuccess($order) : new PaymentFailed($order)
                );
            } catch (\Throwable $e) {
                $isError = true;
                Log::error('Failed to send Kasera callback email', [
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
