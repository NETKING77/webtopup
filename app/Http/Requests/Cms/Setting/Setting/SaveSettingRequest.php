<?php

namespace App\Http\Requests\Cms\Setting\Setting;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveSettingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'value' => 'nullable|array',
            'value.title' => 'nullable|string',
            'value.cms_title' => 'nullable|string',
            'value.email' => 'nullable|email',
            'value.phone' => 'nullable|string',
            'value.privacy_policy' => 'nullable|string',
            'value.terms' => 'nullable|string',
            'value.footer_description' => 'nullable|string',
            'value.cs' => ['nullable', 'url:http,https', 'max:500'],
            'value.social_whatsapp' => ['nullable', 'url:http,https', 'max:500'],
            'value.social_instagram' => ['nullable', 'url:http,https', 'max:500'],
            'value.social_facebook' => ['nullable', 'url:http,https', 'max:500'],
            'value.social_x' => ['nullable', 'url:http,https', 'max:500'],
            'value.logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,ico|max:10240',
            'value.icon' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,ico|max:10240',
            'value.favicon' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,ico|max:10240',
            'value.footer_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,ico|max:10240',
            'value.template_checkout' => 'nullable|string',
            'value.template_payment_confirmation' => 'nullable|string',
            'value.template_payment_rejected' => 'nullable|string',
            'value.template_order_completed' => 'nullable|string',
            'value.template_order_failed' => 'nullable|string',
            'value.template_gift_order_admin_friend_request' => 'nullable|string',
            'value.template_gift_order_user_friend_confirmation' => 'nullable|string',
            'value.template_gift_order_completion' => 'nullable|string',
            'value.manual_transfer_bank' => 'nullable|string',
            'value.manual_transfer_bank_logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'value.manual_transfer_account_name' => 'nullable|string',
            'value.manual_transfer_account_number' => 'nullable|string',
            'value.manual_transfer_type' => 'nullable|in:rekening,qris',
            'value.maintenance_status' => 'nullable|in:active,inactive',
            'value.maintenance_title' => 'nullable|string',
            'value.maintenance_description' => 'nullable|string',
            'value.maintenance_image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'value.currency_rate_mode' => 'nullable|in:auto,manual',
            'value.currency_usd_rate' => 'nullable|numeric|min:1000|max:1000000',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'value.cms_title' => 'judul CMS',
            'value.social_whatsapp' => 'link WhatsApp',
            'value.social_instagram' => 'link Instagram',
            'value.social_facebook' => 'link Facebook',
            'value.social_x' => 'link X',
            'value.currency_rate_mode' => 'mode kurs USD',
            'value.currency_usd_rate' => 'kurs manual USD ke IDR',
        ];
    }
}
