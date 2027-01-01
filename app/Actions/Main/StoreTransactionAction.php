<?php

namespace App\Actions\Main;

use App\Mail\OrderCreated;
use App\Models\Order\Order;
use App\Models\Payment\Payment;
use App\Models\PPOB\PPOBProduct;
use App\Models\Voucher\Voucher;
use App\Models\Voucher\VoucherUse;
use App\Services\KaseraService;
use App\Services\MidtransService;
use App\Services\VodaService;
use App\Traits\WithGenerateReference;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class StoreTransactionAction
{
    use WithGenerateReference;

    public function __construct(
        public readonly MidtransService $midtransService,
        public readonly KaseraService $kaseraService,
        public readonly VodaService $vodaService,
    ) {}

    /**
     * Handle the action.
     */
    public function handle(array $data): Order
    {
        $reference = $this->generateReference(
            model: new Order,
            prefix: 'TRX-'.now()->format('Ymd').'-',
        );

        // Get price from product
        $product = PPOBProduct::find($data['product_id']);

        $data['reference'] = $reference['code'];
        $data['ref_number'] = $reference['number'];
        $data['amount'] = (int) $product->sell_price;
        $data['user_id'] = auth()->id() ?? null;

        // Voucher Logic
        $voucher = null;
        $discountAmount = 0;
        if (isset($data['voucher_code']) && $data['voucher_code']) {
            $voucher = Voucher::where('code', $data['voucher_code'])->lockForUpdate()->first();

            if (! $voucher) {
                throw new \DomainException('Kode voucher tidak ditemukan.');
            }

            $now = now();
            $isValid = $voucher->status
                && (! $voucher->start_date || $now->gte($voucher->start_date))
                && (! $voucher->end_date || $now->lte($voucher->end_date))
                && ($voucher->usage_limit === 0 || $voucher->used_count < $voucher->usage_limit)
                && ($voucher->min_purchase_amount === 0 || $data['amount'] >= $voucher->min_purchase_amount);

            if (! $isValid) {
                throw new \DomainException('Voucher tidak valid, sudah kadaluwarsa, atau kuota telah habis.');
            }

            if ($voucher->type === 'FIXED_AMOUNT') {
                $discountAmount = (int) ($voucher->fixed_amount ?? 0);
            } elseif ($voucher->type === 'PERCENTAGE') {
                $discountAmount = (int) round(($data['amount'] * (float) ($voucher->percentage ?? 0)) / 100);
            }
            $discountAmount = max(0, min($discountAmount, (int) $data['amount']));
        }

        // Apply discount
        $data['discount_amount'] = (int) $discountAmount;
        $amountAfterDiscount = (int) ($data['amount'] - $data['discount_amount']);

        // Get fee if payment type is automatic
        if ($data['payment_type'] === 'automatic') {
            $fee = $data['payment_method'] === 'qris'
                ? $amountAfterDiscount * 0.007 // 0.7% fee for qris based on discounted amount
                : 4000; // Flat 4000 fee for bank transfer

            $data['fee'] = (int) round($fee);
            $data['total_amount'] = (int) ($amountAfterDiscount + $data['fee']);
        } else {
            $data['fee'] = 0;
            $data['total_amount'] = $amountAfterDiscount;
        }

        // If product provider is gift then add step to submited data
        if ($product->provider === 'gift') {
            $data['submited'] = [
                ...$data['submited'],
                'admin_account_ign' => '',
                'admin_add_friend' => false,
                'admin_add_friend_timestamp' => '',
                'user_confirm_friend' => false,
                'user_confirm_friend_timestamp' => '',
                'gift_send' => false,
                'dispute' => false,
                'done' => false,
            ];
        }

        // If product provider is manual_topup
        if ($product->provider === 'manual_topup') {
            $data['submited'] = [
                ...$data['submited'],
                'gift_send' => false,
                'dispute' => false,
                'done' => false,
            ];
        }

        $order = Order::create($data);

        // Record Voucher Usage
        if ($voucher && $discountAmount > 0) {
            VoucherUse::create([
                'voucher_id' => $voucher->id,
                'usable_type' => Order::class,
                'usable_id' => $order->id,
                'before_amount' => $data['amount'],
                'discount_amount' => $discountAmount,
                'after_amount' => $amountAfterDiscount,
            ]);

            $voucher->increment('used_count');
        }

        // Create payment record
        $gateway = strtolower((string) config('payment.gateway', 'midtrans'));
        $orderId = 'PAY-'.bin2hex(random_bytes(12));
        $payment = Payment::create([
            'driver' => $data['payment_type'] === 'automatic' ? $gateway : 'manual',
            'payable_type' => Order::class,
            'payable_id' => $order->id,
            'order_id' => $orderId,
            'transaction_id' => null,
            'payment_type' => $data['payment_method'] === 'qris' ? 'qris' : 'bank_transfer',
            // AUTO_GENERATED
            'account_number' => 'AUTO_GENERATED',
            'channel' => $data['payment_method'],
            'expired_at' => now()->addHours(24),
            'amount' => $order->total_amount,
        ]);

        // Create automatic gateway transaction (Kasera Pay or Midtrans)
        if ($data['payment_type'] === 'automatic') {
            if ($payment->amount < 1) {
                throw new \DomainException('Total pembayaran otomatis minimal Rp 1.');
            }

            if ($gateway === 'kasera') {
                $kasera = $this->kaseraService->createTransaction(
                    externalId: $payment->order_id,
                    amount: $payment->amount,
                    method: $payment->channel,
                    description: trim(($product->brand?->name ? $product->brand->name.' - ' : '').$product->name.' ('.$order->reference.')'),
                    customerName: (string) $order->name,
                    customerEmail: $order->email,
                    returnUrl: transactionUrl($order),
                );

                if (! $kasera['successful']) {
                    throw new \Exception('Failed to create Kasera transaction: '.$kasera['message']);
                }

                $payment->transaction_id = $kasera['transaction_id'];
                $payment->account_number = $kasera['account'] ?? $kasera['checkout_url'];
                $payment->account_code = $kasera['checkout_url'];
                if (! empty($kasera['expires_at'])) {
                    $payment->expired_at = Carbon::parse($kasera['expires_at']);
                }
                $payment->save();
            } else {
                if ($data['payment_method'] === 'qris') {
                    $midtrans = $this->midtransService->createQris(
                        orderId: $payment->order_id,
                        amount: $payment->amount,
                    );
                } else {
                    $midtrans = $this->midtransService->createBankTransfer(
                        orderId: $payment->order_id,
                        bank: $payment->channel,
                        amount: $payment->amount,
                    );
                }

                // Throw an exception if Midtrans transaction creation failed
                if (! $midtrans['successful']) {
                    throw new \Exception('Failed to create Midtrans transaction: '.$midtrans['message']);
                }

                // Update payment with Midtrans details
                $payment->transaction_id = $midtrans['transaction_id'];
                $payment->account_number = $midtrans['account'];
                $payment->account_code = $midtrans['code'] ?? null;
                $payment->save();
            }
        } else {
            // For manual payment, we can set the account number to the payment method for easier reconciliation
            $payment->channel = getSetting('manual_transfer_bank');
            $payment->account_number = getSetting('manual_transfer_account_number');
            $payment->account_code = getSetting('manual_transfer_account_name');
            $payment->save();
        }

        // Send notification to user after DB commit so SMTP latency never holds row locks
        $message = (string) (getSetting('template_checkout') ?? '');
        $message = str_replace('{app_name}', (string) config('app.name'), $message);
        $message = str_replace('{order_id}', (string) $order->reference, $message);
        $message = str_replace('{product}', (string) $product->name, $message);
        $message = str_replace('{total}', numberToCurrency($order->total_amount), $message);
        $message = str_replace('{link}', transactionUrl($order), $message);
        $message = str_replace('{cs_link}', (string) (getSetting('cs') ?? ''), $message);

        DB::afterCommit(function () use ($order, $message) {
            $isMailError = false;
            if ($order->email) {
                try {
                    Mail::to($order->email)->send(
                        new OrderCreated($order)
                    );
                } catch (\Throwable $e) {
                    $isMailError = true;
                    Log::error('Failed to send OrderCreated email', [
                        'reference' => $order->reference,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $order->notifications()->create([
                'provider' => 'email',
                'title' => 'Order Created',
                'content' => $message,
                'error' => $isMailError,
            ]);
        });

        return $order;
    }
}
