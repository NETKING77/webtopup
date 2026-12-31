<?php

namespace App\Actions\Cms\Order\Order;

use App\Enums\PaymentStatusEnum;
use App\Jobs\SubmitOrderToProvider;
use App\Mail\PaymentFailed;
use App\Mail\PaymentSuccess;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ValidatePaymentAction
{
    /**
     * Handle the action.
     */
    public function handle(Order $order, int $status): void
    {
        $isApproved = $status === PaymentStatusEnum::SETTLEMENT->value;

        DB::transaction(function () use ($order, $status, $isApproved) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::where('id', $lockedOrder->payment?->id)->lockForUpdate()->firstOrFail();

            if ($payment->driver !== 'manual') {
                throw new \Exception('Manual payment validation is only allowed for manual transfer payments.');
            }

            if ($payment->paid_at || $lockedOrder->payment_status !== PaymentStatusEnum::PENDING) {
                throw new \Exception('Payment cannot be validated in its current state.');
            }

            if ($isApproved && $payment->expired_at && $payment->expired_at->isPast()) {
                throw new \Exception('Payment has already expired.');
            }

            if ($isApproved) {
                $payment->update([
                    'paid_at' => now(),
                ]);

                $lockedOrder->update([
                    'payment_status' => PaymentStatusEnum::SETTLEMENT,
                ]);
            } else {
                $lockedOrder->update([
                    'payment_status' => $status,
                ]);
                $lockedOrder->releaseVoucherUsage();
            }
        });

        $order->loadMissing('product');

        if ($isApproved) {
            if ($order->product?->provider === 'digiflazz') {
                SubmitOrderToProvider::dispatch($order->id);
            }

            $this->sendNotification($order, true);
        } else {
            $this->sendNotification($order, false);
        }

        // Log activity
        activity()
            ->performedOn($order)
            ->withProperties([
                'status' => $status,
            ])
            ->log('Payment '.($isApproved ? 'approved' : 'rejected'));
    }

    protected function sendNotification(Order $order, bool $isSuccess): void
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
                Log::error('Failed to send payment validation email', [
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
