<?php

namespace App\Jobs;

use App\Enums\PaymentStatusEnum;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use App\Models\Voucher\Voucher;
use App\Models\Voucher\VoucherUse;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ExpirePayments implements ShouldQueue
{
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Payment::query()
            ->where('expired_at', '<=', now())
            ->whereHasMorph('payable', '*', function ($query) {
                $query->where('payment_status', PaymentStatusEnum::PENDING);
            })
            ->with('payable')
            ->chunkById(100, function ($payments) {
                $orderIds = $payments
                    ->filter(fn (Payment $payment) => $payment->payable instanceof Order && $payment->payable->payment_status === PaymentStatusEnum::PENDING)
                    ->map(fn (Payment $payment) => $payment->payable->getKey())
                    ->unique()
                    ->values()
                    ->all();

                $voucherByOrderId = $orderIds !== []
                    ? VoucherUse::query()
                        ->where('usable_type', (new Order)->getMorphClass())
                        ->whereIn('usable_id', $orderIds)
                        ->pluck('voucher_id', 'usable_id')
                        ->all()
                    : [];

                foreach ($payments as $payment) {
                    if ($payment->payable && $payment->payable->payment_status === PaymentStatusEnum::PENDING) {
                        DB::transaction(function () use ($payment, $voucherByOrderId) {
                            $payable = $payment->payable;
                            $updated = $payable->newQuery()
                                ->whereKey($payable->getKey())
                                ->where('payment_status', PaymentStatusEnum::PENDING)
                                ->update(['payment_status' => PaymentStatusEnum::EXPIRED]);

                            if ($updated > 0 && $payable instanceof Order) {
                                $voucherId = $voucherByOrderId[$payable->getKey()] ?? null;
                                if ($voucherId) {
                                    Voucher::whereKey($voucherId)
                                        ->where('used_count', '>', 0)
                                        ->decrement('used_count');
                                }
                            }
                        });
                    }
                }
            });
    }
}
