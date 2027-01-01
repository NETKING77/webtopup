<?php

namespace App\Http\Requests\Main;

use App\Models\PPOB\PPOBProduct;
use App\Rules\TurnstileRule;
use App\Services\GameProService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => 'nullable|in:id,id+server',
            'account_id' => 'required_if:type,id,id+server|nullable|string|max:100',
            'server_id' => 'required_if:type,id+server|nullable|string|max:100',
            'product_id' => ['required', 'integer', Rule::exists('p_p_o_b_products', 'id')->where('status', true)],
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:255',
            'phone' => 'required|numeric|digits_between:8,16',
            'payment_type' => 'required|in:automatic,manual',
            'payment_method' => [
                'required',
                'string',
                'max:255',
                Rule::when(
                    $this->input('payment_type') === 'automatic',
                    [Rule::in(['qris', 'bca', 'bni', 'bri', 'mandiri', 'permata', 'cimb'])],
                ),
            ],
            'voucher_code' => 'nullable|string|max:100|exists:vouchers,code',
            'cf_turnstile_response' => $this->routeIs('cms.*') ? ['nullable'] : [new TurnstileRule('checkout')],
        ];
    }

    /**
     * Handle a passed validation attempt.
     */
    protected function passedValidation(): void
    {
        $product = PPOBProduct::with('brand.category')->findOrFail($this->product_id);

        if (! $product->brand || ! $product->brand->status || ($product->brand->category && ! $product->brand->category->status)) {
            throw ValidationException::withMessages([
                'product_id' => 'Produk atau brand sedang tidak aktif.',
            ]);
        }

        // Pro Version
        $gameProService = new GameProService;
        // Check the brand if the brand is mobile legends, check the server and uid
        if (Str::contains(strtolower($product->brand->name), 'mobile legend')) {
            if (! filled($this->account_id) || ! filled($this->server_id)) {
                throw ValidationException::withMessages([
                    'account_id' => 'ID game dan server wajib diisi.',
                ]);
            }

            $resolve = $gameProService->resolveAccount(
                game: 'mobilelegend',
                uid: (string) $this->account_id,
                server: (string) $this->server_id,
            );

            if (! $resolve['status']) {
                $message = ($resolve['error_type'] ?? null) === 'service_unavailable'
                    ? 'Pengecekan ID game sementara tidak tersedia. Silakan coba lagi nanti.'
                    : 'ID game atau server tidak valid.';

                throw ValidationException::withMessages([
                    'account_id' => $message,
                ]);
            }
        }

        // Merge additional data
        $this->merge([
            'p_p_o_b_brand_id' => $product->p_p_o_b_brand_id,
            'p_p_o_b_product_id' => $product->id,
            'submited' => [
                'account_id' => $this->account_id,
                'server_id' => $this->server_id ?? null,
            ],
        ]);
    }
}
