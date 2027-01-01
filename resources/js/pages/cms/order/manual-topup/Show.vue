<script setup lang="ts">
import { index } from '@/actions/App/Http/Controllers/Cms/Order/ManualTopupOrderController';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { BreadcrumbItem } from '@/types';
import { OrderDataItem } from '@/types/cms/main';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';
import DeliveryProgressCard from './components/DeliveryProgressCard.vue';
import OrderInformationCard from './components/OrderInformationCard.vue';
import OrderNotificationsCard from './components/OrderNotificationsCard.vue';

dayjs.extend(relativeTime);

const props = defineProps<{
    order: OrderDataItem;
    mlAccountNickname?: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Manual Topup', href: index().url },
    { title: props.order.reference, href: '#' },
];

defineOptions({ layout: AppLayout });
usePageBreadcrumbs(breadcrumbs);
</script>

<template>
    <div class="w-full py-2 sm:py-4">
        <Head title="Detail Manual Topup" />
        <div class="grid grid-cols-1 gap-5 sm:gap-6 xl:grid-cols-3">
            <!-- Left Column: Order Information -->
            <div class="min-w-0 space-y-5 sm:space-y-6 xl:col-span-2">
                <!-- Header -->
                <div>
                    <h1 class="text-xl font-bold break-all sm:text-2xl">
                        Pesanan {{ order.reference }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Dibuat pada
                        {{
                            dayjs(order.created_at).format(
                                'DD MMMM YYYY, HH:mm',
                            )
                        }}
                    </p>
                </div>

                <!-- Order Information Card -->
                <OrderInformationCard
                    :order="order"
                    :ml-account-nickname="mlAccountNickname"
                />

                <!-- Delivery Progress Card -->
                <DeliveryProgressCard :order="order" />
            </div>

            <!-- Right Column: Order Notifications -->
            <div class="min-w-0 space-y-6 xl:col-span-1">
                <OrderNotificationsCard :order="order" />
            </div>
        </div>
    </div>
</template>
