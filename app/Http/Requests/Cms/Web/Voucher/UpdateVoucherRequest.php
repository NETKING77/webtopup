<?php

namespace App\Http\Requests\Cms\Web\Voucher;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVoucherRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => 'required|string|max:255|unique:vouchers,code,'.$this->voucher->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|string|in:FIXED_AMOUNT,PERCENTAGE',
            'fixed_amount' => ['nullable', 'regex:/^[0-9.]+$/'],
            'percentage' => 'nullable|numeric|between:0,100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'min_purchase_amount' => ['nullable', 'regex:/^[0-9.]+$/'],
            'usage_limit' => ['nullable', 'regex:/^[0-9.]+$/'],
            'status' => 'boolean',
        ];
    }
}
