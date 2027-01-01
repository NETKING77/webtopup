<script setup lang="ts">
import StatusBadge from '@/components/transaction/StatusBadge.vue';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { OrderDataItem } from '@/types/cms/main';

defineProps<{
    order: OrderDataItem;
    mlAccountNickname?: string;
}>();

const { t } = useLocale();
const { isUsd, formatPrice, formatIdr } = useCurrency();
</script>

<template>
    <div
        class="rounded-lg border border-border/50 bg-card p-4 shadow-sm sm:p-6"
    >
        <h2 class="mb-4 text-base font-bold text-foreground sm:text-lg">
            {{ t('transaction.orderDetailsTitle') }}
        </h2>

        <div class="space-y-4">
            <!-- Order Reference -->
            <div>
                <p class="text-xs text-muted-foreground">
                    {{ t('transaction.orderNumber') }}
                </p>
                <p
                    class="font-mono text-sm font-medium break-all text-foreground"
                >
                    {{ order.reference }}
                </p>
            </div>

            <!-- Product Info -->
            <div class="flex items-start gap-3 rounded-lg bg-muted/50 p-3">
                <img
                    v-if="order?.product?.image"
                    :src="order.product.image"
                    :alt="order.product.name"
                    class="h-14 w-14 shrink-0 rounded-lg object-cover sm:h-16 sm:w-16"
                />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs text-muted-foreground">
                        {{ order?.brand?.name }}
                    </p>
                    <p class="font-medium break-words text-foreground">
                        {{ order?.product?.name }}
                    </p>
                    <p class="mt-1 text-sm font-bold text-primary">
                        {{ formatPrice(order.amount) }}
                    </p>
                </div>
            </div>

            <!-- Account Details -->
            <div class="space-y-2 rounded-lg bg-muted/50 p-3">
                <div>
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.accountId') }}
                    </p>
                    <p class="font-medium break-all text-foreground">
                        {{ order.submited.account_id }}
                    </p>
                </div>
                <div v-if="order.submited.server_id">
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.server') }}
                    </p>
                    <p class="font-medium break-words text-foreground">
                        {{ order.submited.server_id }}
                    </p>
                </div>
                <div v-if="mlAccountNickname">
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.username') }}
                    </p>
                    <p class="font-medium break-words text-foreground">
                        {{ mlAccountNickname }}
                    </p>
                </div>
            </div>

            <!-- Contact Info -->
            <div class="space-y-2">
                <div>
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.name') }}
                    </p>
                    <p class="text-sm break-words text-foreground">
                        {{ order.name }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.whatsapp') }}
                    </p>
                    <p class="text-sm break-all text-foreground">
                        {{ order.phone }}
                    </p>
                </div>
                <div v-if="order.email">
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.email') }}
                    </p>
                    <p class="text-sm break-all text-foreground">
                        {{ order.email }}
                    </p>
                </div>
            </div>

            <!-- Price Breakdown -->
            <div class="space-y-2 border-t border-border/50 pt-3">
                <div class="flex justify-between text-sm">
                    <span class="text-muted-foreground">{{
                        t('transaction.productPrice')
                    }}</span>
                    <span class="text-foreground">
                        {{ formatPrice(order.amount) }}
                    </span>
                </div>
                <div v-if="order.fee > 0" class="flex justify-between text-sm">
                    <span class="text-muted-foreground">{{
                        t('transaction.adminFee')
                    }}</span>
                    <span class="text-foreground">
                        {{ formatPrice(order.fee) }}
                    </span>
                </div>
                <div
                    v-if="order.discount_amount > 0"
                    class="flex justify-between text-sm"
                >
                    <span class="text-muted-foreground">{{
                        t('transaction.discountVoucher')
                    }}</span>
                    <span class="text-foreground">
                        {{ formatPrice(-order.discount_amount) }}
                    </span>
                </div>
                <div class="space-y-1 border-t border-border/50 pt-2">
                    <div class="flex justify-between">
                        <span class="font-medium text-foreground">{{
                            t('transaction.total')
                        }}</span>
                        <span class="text-lg font-bold text-primary">
                            {{ formatPrice(order.total_amount) }}
                        </span>
                    </div>
                    <p
                        v-if="isUsd"
                        class="text-right text-xs text-muted-foreground"
                    >
                        {{
                            t('transaction.actualChargeIdr', {
                                amount: formatIdr(order.total_amount),
                            })
                        }}
                    </p>
                </div>
            </div>

            <!-- Status -->
            <div class="space-y-2 border-t border-border/50 pt-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm text-muted-foreground">
                        {{ t('transaction.paymentStatus') }}
                    </span>
                    <StatusBadge
                        :status="order.payment_status"
                        type="payment"
                    />
                </div>
                <div
                    class="flex flex-wrap items-center justify-between gap-2"
                    v-if="order.product?.provider === 'digiflazz'"
                >
                    <span class="text-sm text-muted-foreground">
                        {{ t('transaction.topupStatus') }}
                    </span>
                    <StatusBadge :status="order.topup_status" type="topup" />
                </div>
                <div
                    class="flex flex-wrap items-center justify-between gap-2"
                    v-else
                >
                    <span class="text-sm text-muted-foreground">
                        {{ t('transaction.giftTopupStatus') }}
                    </span>
                    <span
                        class="inline-flex w-fit items-center rounded-md px-2.5 py-1 text-xs font-semibold"
                        :class="{
                            'border-green-500/20 bg-green-500/10 text-green-500':
                                order.submited.gift_send,
                            'border-yellow-500/20 bg-yellow-500/10 text-yellow-500':
                                !order.submited.gift_send,
                        }"
                    >
                        {{
                            order.submited.gift_send
                                ? t('transaction.statusSuccess')
                                : t('transaction.statusProcessing')
                        }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
