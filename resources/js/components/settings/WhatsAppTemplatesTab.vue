<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { type SettingValue } from '@/types/cms/setting';

defineProps<{
    setting?: SettingValue;
    errors: Record<string, string>;
}>();
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="template_checkout">Template Checkout</Label>
                <Textarea
                    id="template_checkout"
                    name="value[template_checkout]"
                    :default-value="setting?.template_checkout"
                    placeholder="Template WhatsApp untuk checkout"
                    rows="8"
                />
                <InputError :message="errors['value.template_checkout']" />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {app_name}, {order_id}, {product},
                    {total}, {link}, {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_payment_confirmation"
                    >Template Konfirmasi Pembayaran</Label
                >
                <Textarea
                    id="template_payment_confirmation"
                    name="value[template_payment_confirmation]"
                    :default-value="setting?.template_payment_confirmation"
                    placeholder="Template WhatsApp untuk konfirmasi pembayaran"
                    rows="8"
                />
                <InputError
                    :message="errors['value.template_payment_confirmation']"
                />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id},
                    {app_name}, {link}, {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_payment_rejected"
                    >Template Pembayaran Ditolak</Label
                >
                <Textarea
                    id="template_payment_rejected"
                    name="value[template_payment_rejected]"
                    :default-value="setting?.template_payment_rejected"
                    placeholder="Template WhatsApp untuk penolakan pembayaran"
                    rows="8"
                />
                <InputError
                    :message="errors['value.template_payment_rejected']"
                />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id}, {link},
                    {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_order_completed"
                    >Template Pesanan Selesai</Label
                >
                <Textarea
                    id="template_order_completed"
                    name="value[template_order_completed]"
                    :default-value="setting?.template_order_completed"
                    placeholder="Template WhatsApp untuk pesanan selesai"
                    rows="8"
                />
                <InputError
                    :message="errors['value.template_order_completed']"
                />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id},
                    {app_name}, {link}, {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_order_failed">Template Pesanan Gagal</Label>
                <Textarea
                    id="template_order_failed"
                    name="value[template_order_failed]"
                    :default-value="setting?.template_order_failed"
                    placeholder="Template WhatsApp untuk pesanan gagal"
                    rows="8"
                />
                <InputError :message="errors['value.template_order_failed']" />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id}, {link},
                    {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_gift_order_admin_friend_request"
                    >Pesanan Gift - Template Permintaan Pertemanan Admin</Label
                >
                <Textarea
                    id="template_gift_order_admin_friend_request"
                    name="value[template_gift_order_admin_friend_request]"
                    :default-value="
                        setting?.template_gift_order_admin_friend_request
                    "
                    placeholder="Template WhatsApp untuk permintaan pertemanan admin pada pesanan gift"
                    rows="8"
                />
                <InputError
                    :message="
                        errors['value.template_gift_order_admin_friend_request']
                    "
                />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id}, {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_gift_order_user_friend_confirmation"
                    >Pesanan Gift - Template Konfirmasi Pertemanan Pengguna</Label
                >
                <Textarea
                    id="template_gift_order_user_friend_confirmation"
                    name="value[template_gift_order_user_friend_confirmation]"
                    :default-value="
                        setting?.template_gift_order_user_friend_confirmation
                    "
                    placeholder="Template WhatsApp untuk konfirmasi pertemanan pengguna pada pesanan gift"
                    rows="8"
                />
                <InputError
                    :message="
                        errors[
                            'value.template_gift_order_user_friend_confirmation'
                        ]
                    "
                />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id},
                    {app_name}, {cs_link}
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="template_gift_order_completion"
                    >Pesanan Gift - Template Penyelesaian</Label
                >
                <Textarea
                    id="template_gift_order_completion"
                    name="value[template_gift_order_completion]"
                    :default-value="setting?.template_gift_order_completion"
                    placeholder="Template WhatsApp untuk penyelesaian pesanan gift"
                    rows="8"
                />
                <InputError
                    :message="errors['value.template_gift_order_completion']"
                />
                <p class="text-xs text-muted-foreground">
                    Variabel yang tersedia: {customer_name}, {order_id},
                    {app_name}, {cs_link}
                </p>
            </div>
        </div>
    </div>
</template>
