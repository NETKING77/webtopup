<script setup lang="ts">
import DeliveryProgressCard from '@/components/transaction/DeliveryProgressCard.vue';
import OrderDetails from '@/components/transaction/OrderDetails.vue';
import PaymentInstructions from '@/components/transaction/PaymentInstructions.vue';
import { useLocale } from '@/composables/useLocale';
import { useMainLayout } from '@/composables/useMainLayout';
import MainLayout from '@/layouts/MainLayout.vue';
import { sanitizeUrl } from '@/lib/sanitize';
import { OrderDataItem } from '@/types/cms/main';
import { Head, usePage } from '@inertiajs/vue3';

defineOptions({
    layout: MainLayout,
});

useMainLayout();

defineProps<{
    order: OrderDataItem;
    mlAccountNickname?: string;
    signedUpdateUrl: string;
}>();

const page = usePage();
const { t } = useLocale();
const csLink = sanitizeUrl(
    page.props.setting?.cs,
    'https://wa.me/6285642352531',
);
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head
            :title="
                t('transaction.detailPageTitle', {
                    reference: order.reference,
                })
            "
        />

        <!-- Main Content -->
        <main class="flex-1">
            <div class="mx-auto max-w-5xl px-3 py-5 sm:px-4 sm:py-8 lg:px-6">
                <!-- Page Title -->
                <div class="mb-5 sm:mb-6">
                    <h1 class="text-xl font-bold text-foreground sm:text-2xl">
                        {{ t('transaction.detailHeading') }}
                    </h1>
                    <p class="text-xs text-muted-foreground sm:text-sm">
                        {{ t('transaction.detailSubtitle') }}
                    </p>
                </div>

                <!-- Content Grid -->
                <div class="grid gap-4 sm:gap-6 lg:grid-cols-2">
                    <!-- Left Column - Order Details -->
                    <div class="min-w-0">
                        <OrderDetails
                            :order="order"
                            :ml-account-nickname="mlAccountNickname"
                        />
                    </div>

                    <!-- Right Column - Payment Instructions -->
                    <div class="min-w-0">
                        <PaymentInstructions
                            v-if="order.payment"
                            :payment="order.payment"
                            :order-reference="order.reference"
                            :total-amount="order.total_amount"
                            :update-url="signedUpdateUrl"
                        />
                    </div>
                </div>

                <!-- Delivery Progress Section -->
                <div
                    v-if="
                        order.payment_status !== 0 &&
                        order.payment_status !== -1 &&
                        order.payment_status !== -2 &&
                        (order.product?.provider === 'gift' ||
                            order.product?.provider === 'manual_topup')
                    "
                    class="mt-6"
                >
                    <DeliveryProgressCard :order="order" />
                </div>

                <!-- Help Section -->
                <div
                    class="mt-6 rounded-lg border border-border/50 bg-card p-4"
                >
                    <p class="text-sm text-muted-foreground">
                        💬 {{ t('transaction.helpText') }}
                        <a
                            :href="csLink"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-medium text-primary hover:underline"
                        >
                            WhatsApp
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>
