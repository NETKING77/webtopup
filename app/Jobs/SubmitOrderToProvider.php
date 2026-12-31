<?php

namespace App\Jobs;

use App\Enums\DigiflazzStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Mail\TopupFailed;
use App\Mail\TopupSuccess;
use App\Models\Order\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Triyatna\Digiflazz\Digiflazz;

class SubmitOrderToProvider implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(public readonly int $orderId) {}

    /**
     * Submit a paid order to the upstream supplier.
     */
    public function handle(): void
    {
        $order = Order::with('product')->find($this->orderId);

        if (! $order || $order->product?->provider !== 'digiflazz') {
            return;
        }

        // Only submit settled orders and never call the supplier twice for completed orders.
        if (
            $order->payment_status !== PaymentStatusEnum::SETTLEMENT
            || $order->topup_status === DigiflazzStatusEnum::SUCCESS
        ) {
            return;
        }

        $accountId = (string) ($order->submited['account_id'] ?? '');
        $serverId = (string) ($order->submited['server_id'] ?? '');

        $response = Digiflazz::createPrepaidTransaction(
            productCode: $order->product->sku,
            customerNo: $accountId.$serverId,
            refId: $order->reference,
        );

        if (! $response) {
            throw new \RuntimeException('Empty response from Digiflazz');
        }

        $rc = (string) ($response->get('rc') ?? '');
        $status = strtolower((string) ($response->get('status') ?? ''));

        if ($rc === '00' && $status === 'sukses') {
            $order->update([
                'sn' => $response->get('sn'),
                'topup_status' => DigiflazzStatusEnum::SUCCESS,
            ]);

            if ($order->email) {
                try {
                    Mail::to($order->email)->send(new TopupSuccess($order));
                } catch (\Throwable $e) {
                    Log::error('Failed to send TopupSuccess email', [
                        'reference' => $order->reference,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return;
        }

        if ($rc === '03' || $status === 'pending') {
            $order->update([
                'topup_status' => DigiflazzStatusEnum::ON_PROGRESS,
            ]);

            return;
        }

        if ($response->isFailed() || $status === 'gagal') {
            throw new \RuntimeException(
                'Digiflazz rejected transaction (rc='.($rc !== '' ? $rc : 'unknown').'): '.(string) ($response->getMessage() ?? 'Unknown error')
            );
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $e): void
    {
        $order = Order::with('product')->find($this->orderId);

        if (! $order || $order->topup_status === DigiflazzStatusEnum::SUCCESS) {
            return;
        }

        $order->update([
            'topup_status' => DigiflazzStatusEnum::FAILED,
        ]);

        Log::error('Failed to submit order to Digiflazz', [
            'reference' => $order->reference,
            'error' => $e?->getMessage(),
        ]);

        if ($order->email) {
            try {
                Mail::to($order->email)->send(new TopupFailed($order));
            } catch (\Throwable $mailError) {
                Log::error('Failed to send TopupFailed email', [
                    'reference' => $order->reference,
                    'error' => $mailError->getMessage(),
                ]);
            }
        }
    }
}
