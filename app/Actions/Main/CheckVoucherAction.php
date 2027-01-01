<?php

namespace App\Actions\Main;

use App\Models\Voucher\Voucher;

class CheckVoucherAction
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function handle(array $data)
    {
        $voucher = Voucher::where('code', $data['voucher_code'])->first();

        if (! $voucher) {
            return [
                'valid' => false,
                'message' => __('storefront.voucher_not_found'),
            ];
        }

        // Check active status
        if (! $voucher->status) {
            return [
                'valid' => false,
                'message' => __('storefront.voucher_inactive'),
            ];
        }

        // Check date range
        $now = now();
        if ($voucher->start_date && $now->lt($voucher->start_date)) {
            return [
                'valid' => false,
                'message' => __('storefront.voucher_not_started'),
            ];
        }
        if ($voucher->end_date && $now->gt($voucher->end_date)) {
            return [
                'valid' => false,
                'message' => __('storefront.voucher_expired'),
            ];
        }

        // Check usage limit
        if ($voucher->usage_limit > 0 && $voucher->used_count >= $voucher->usage_limit) {
            return [
                'valid' => false,
                'message' => __('storefront.voucher_limit_reached'),
            ];
        }

        // Check minimum purchase amount
        if ($voucher->min_purchase_amount > 0 && $data['amount'] < $voucher->min_purchase_amount) {
            return [
                'valid' => false,
                'message' => __('storefront.voucher_min_purchase', [
                    'amount' => numberToCurrency($voucher->min_purchase_amount),
                ]),
            ];
        }

        // Calculate discount (always integer IDR to match payment gateways & DB columns)
        $discount = 0;
        if ($voucher->type === 'FIXED_AMOUNT') {
            $discount = (int) ($voucher->fixed_amount ?? 0);
        } elseif ($voucher->type === 'PERCENTAGE') {
            $discount = (int) round(((int) $data['amount'] * (float) ($voucher->percentage ?? 0)) / 100);
        }

        // Ensure discount doesn't exceed transaction amount
        $discount = max(0, min($discount, (int) $data['amount']));

        return [
            'valid' => true,
            'discount_amount' => $discount,
            'voucher_code' => $voucher->code,
            'type' => $voucher->type,
        ];
    }
}
