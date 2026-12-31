<script setup lang="ts">
import { index as dashboard } from '@/actions/App/Http/Controllers/Cms/DashboardController';
import OrdersNotProcessedTable from '@/components/dashboard/OrdersNotProcessedTable.vue';
import OrdersPaymentReviewTable from '@/components/dashboard/OrdersPaymentReviewTable.vue';
import OrdersWaitingTable from '@/components/dashboard/OrdersWaitingTable.vue';
import StatsCards from '@/components/dashboard/StatsCards.vue';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { OrderDataItem } from '@/types/cms/main';
import { Head } from '@inertiajs/vue3';

defineOptions({
    layout: AppLayout,
});

interface DashboardStats {
    notProcessed: number;
    waiting: number;
    ready: number;
    gifted: number;
    revenue: number;
    paymentReview: number;
}

defineProps<{
    stats: DashboardStats;
    ordersWaiting: OrderDataItem[];
    ordersNotProcessed: OrderDataItem[];
    ordersPaymentReview: OrderDataItem[];
}>();

usePageBreadcrumbs([
    {
        title: 'Dasbor',
        href: dashboard().url,
    },
]);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Head title="Dasbor" />

        <!-- Stats Cards -->
        <StatsCards :stats="stats" />

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <!-- Payment Review Table -->
            <OrdersPaymentReviewTable :orders="ordersPaymentReview" />

            <!-- Orders Waiting Table -->
            <OrdersWaitingTable :orders="ordersWaiting" />

            <!-- Orders Not Processed Table -->
            <OrdersNotProcessedTable :orders="ordersNotProcessed" />
        </div>
    </div>
</template>
