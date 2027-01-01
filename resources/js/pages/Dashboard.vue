<script setup lang="ts">
import { index as dashboard } from '@/actions/App/Http/Controllers/Cms/DashboardController';
import CompletionGaugeCard from '@/components/dashboard/CompletionGaugeCard.vue';
import MonthlyRevenueChart from '@/components/dashboard/MonthlyRevenueChart.vue';
import OrderActivityHeatmap from '@/components/dashboard/OrderActivityHeatmap.vue';
import OrdersQueueCard from '@/components/dashboard/OrdersQueueCard.vue';
import OrderStatusDonutCard from '@/components/dashboard/OrderStatusDonutCard.vue';
import StatsCards from '@/components/dashboard/StatsCards.vue';
import type {
    DashboardAnalytics,
    DashboardStats,
    QueueTab,
} from '@/components/dashboard/types';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import type { OrderDataItem } from '@/types/cms/main';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({
    layout: AppLayout,
});

defineProps<{
    stats: DashboardStats;
    analytics: DashboardAnalytics;
    ordersWaiting: OrderDataItem[];
    ordersNotProcessed: OrderDataItem[];
    ordersPaymentReview: OrderDataItem[];
}>();

const activeQueueTab = ref<QueueTab>('review');
const queueAnchorRef = ref<HTMLElement | null>(null);

function handleSelectQueue(tab: QueueTab): void {
    activeQueueTab.value = tab;
    queueAnchorRef.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'nearest',
    });
}

usePageBreadcrumbs([
    {
        title: 'Dasbor',
        href: dashboard().url,
    },
]);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4">
        <Head title="Dasbor" />

        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold tracking-tight text-foreground">
                Dasbor
            </h1>
        </div>

        <div class="grid grid-cols-12 gap-4">
            <!-- Row 1: 4 Corbel KPI Tiles with Mini-Visuals -->
            <div class="col-span-12">
                <StatsCards
                    :stats="stats"
                    :analytics="analytics"
                    @select-queue="handleSelectQueue"
                />
            </div>

            <!-- Row 2: 31-Tick Completion Gauge + 12-Month Hatched Revenue Chart -->
            <div class="col-span-12 xl:col-span-4">
                <CompletionGaugeCard :stats="stats" class="h-full" />
            </div>
            <div class="col-span-12 xl:col-span-8">
                <MonthlyRevenueChart :analytics="analytics" class="h-full" />
            </div>

            <!-- Row 3: 7x4 Order Activity Heatmap + Interactive Status Donut -->
            <div class="col-span-12 xl:col-span-7">
                <OrderActivityHeatmap
                    :heatmap="analytics.heatmap"
                    class="h-full"
                />
            </div>
            <div class="col-span-12 xl:col-span-5">
                <OrderStatusDonutCard
                    :stats="stats"
                    class="h-full"
                    @select-queue="handleSelectQueue"
                />
            </div>

            <!-- Row 4: Unified Tabbed Action Queue -->
            <div ref="queueAnchorRef" class="col-span-12">
                <OrdersQueueCard
                    v-model:active-tab="activeQueueTab"
                    :orders-payment-review="ordersPaymentReview"
                    :orders-waiting="ordersWaiting"
                    :orders-not-processed="ordersNotProcessed"
                />
            </div>
        </div>
    </div>
</template>
