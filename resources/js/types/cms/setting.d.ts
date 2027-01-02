export interface SettingValue {
    title: string;
    cms_title?: string | null;
    email: string;
    phone: string;
    logo: string;
    icon: string;
    favicon: string;
    footer_logo?: string;
    privacy_policy: string;
    terms: string;
    footer_description: string;
    cs: string;
    social_whatsapp?: string | null;
    social_instagram?: string | null;
    social_facebook?: string | null;
    social_x?: string | null;
    template_checkout?: string;
    template_payment_confirmation?: string;
    template_payment_rejected?: string;
    template_order_completed?: string;
    template_order_failed?: string;
    template_gift_order_admin_friend_request?: string;
    template_gift_order_user_friend_confirmation?: string;
    template_gift_order_completion?: string;
    manual_transfer_bank?: string;
    manual_transfer_bank_logo?: string;
    manual_transfer_account_name?: string;
    manual_transfer_account_number?: string;
    manual_transfer_type?: 'rekening' | 'qris';
    maintenance_status?: 'active' | 'inactive';
    maintenance_title?: string;
    maintenance_description?: string;
    maintenance_image?: string;
    currency_rate_mode?: 'auto' | 'manual';
    currency_usd_rate?: number;
}

export interface Setting {
    id: number;
    value: SettingValue;
    created_at?: string;
    updated_at?: string;
}
