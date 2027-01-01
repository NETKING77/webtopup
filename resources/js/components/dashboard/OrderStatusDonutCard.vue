<script setup lang="ts">
import { computed, ref } from 'vue';
import type { DashboardStats, QueueTab } from './types';

const props = defineProps<{
    stats: DashboardStats;
}>();

const emit = defineEmits<{
    (e: 'select-queue', tab: QueueTab): void;
}>();

const RADIUS = 62;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;
const GAP = 1.6;

const focusIndex = ref(-1);

interface StatusPart {
    key: 'review' | 'notProcessed' | 'waiting' | 'ready' | 'gifted';
    label: string;
    value: number;
    color: string;
    queueTab?: QueueTab;
}

const parts = computed<StatusPart[]>(() => [
    {
        key: 'review',
        label: 'Tinjauan Pembayaran',
        value: props.stats.paymentReview,
        color: '#f97316',
        queueTab: 'review',
    },
    {
        key: 'notProcessed',
        label: 'Belum Diproses',
        value: props.stats.notProcessed,
        color: 'var(--primary)',
        queueTab: 'notProcessed',
    },
    {
        key: 'waiting',
        label: 'Masa Tunggu',
        value: props.stats.waiting,
        color: 'hsl(220 14% 52%)',
        queueTab: 'waiting',
    },
    {
        key: 'ready',
        label: 'Siap Kirim Gift',
        value: props.stats.ready,
        color: '#22c55e',
        queueTab: 'waiting',
    },
    {
        key: 'gifted',
        label: 'Terkirim',
        value: props.stats.gifted,
        color: 'var(--chart-2)',
    },
]);

const totalOrders = computed(() =>
    parts.value.reduce((sum, item) => sum + item.value, 0),
);

const largestIndex = computed(() =>
    parts.value.reduce(
        (best, item, idx) =>
            item.value > (parts.value[best]?.value ?? 0) ? idx : best,
        0,
    ),
);

const activePart = computed(() => {
    const idx = focusIndex.value < 0 ? largestIndex.value : focusIndex.value;

    return parts.value[idx] ?? null;
});

const centerPercent = computed(() => {
    if (totalOrders.value <= 0 || !activePart.value) {
        return 0;
    }

    return Math.round((activePart.value.value / totalOrders.value) * 100);
});

const centerLabel = computed(() => {
    if (totalOrders.value <= 0 || !activePart.value) {
        return 'Kosong';
    }

    return activePart.value.label;
});

const segments = computed(() => {
    let acc = 0;

    return parts.value.map((part, idx) => {
        const sharePct =
            totalOrders.value > 0 ? (part.value / totalOrders.value) * 100 : 0;
        const start = acc;
        acc += sharePct;

        const visibleLen = Math.max(0, sharePct - GAP) / 100;
        const dash = visibleLen * CIRCUMFERENCE;
        const rotation = -90 + (start + GAP / 2) * 3.6;

        return {
            ...part,
            idx,
            dash: dash.toFixed(2),
            rotation: rotation.toFixed(1),
        };
    });
});

function handlePartClick(part: StatusPart): void {
    if (part.queueTab) {
        emit('select-queue', part.queueTab);
    }
}
</script>

<template>
    <section
        aria-label="Status pesanan"
        class="flex flex-col justify-between rounded-[20px] border border-border bg-card p-4 sm:p-5"
    >
        <h2 class="mb-3.5 text-sm font-semibold text-foreground">
            Status Pesanan
        </h2>

        <div
            class="grid grid-cols-1 items-center gap-4 sm:grid-cols-[minmax(0,1fr)_164px]"
        >
            <div class="min-w-0">
                <div
                    class="text-2xl font-bold tracking-tight text-foreground tabular-nums"
                >
                    {{ totalOrders }}
                </div>
                <div class="mt-0.5 mb-3 text-xs text-muted-foreground">
                    Total pesanan gift &amp; manual
                </div>

                <ul class="m-0 list-none space-y-0.5 p-0">
                    <li v-for="(part, idx) in parts" :key="part.key">
                        <button
                            type="button"
                            class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs transition-opacity hover:bg-secondary/60"
                            :class="{
                                'opacity-40':
                                    focusIndex >= 0 && focusIndex !== idx,
                            }"
                            @mouseenter="focusIndex = idx"
                            @mouseleave="focusIndex = -1"
                            @focus="focusIndex = idx"
                            @blur="focusIndex = -1"
                            @click="handlePartClick(part)"
                        >
                            <span
                                class="h-2.5 w-2.5 shrink-0 rounded-[3px]"
                                :style="{ backgroundColor: part.color }"
                            />
                            <span
                                class="flex-1 truncate text-left text-muted-foreground"
                            >
                                {{ part.label }}
                            </span>
                            <b
                                class="font-semibold text-foreground tabular-nums"
                            >
                                {{ part.value }}
                            </b>
                        </button>
                    </li>
                </ul>
            </div>

            <div
                class="relative aspect-square w-[144px] justify-self-center sm:w-[164px]"
            >
                <svg
                    viewBox="0 0 160 160"
                    class="block h-full w-full overflow-visible"
                    role="img"
                    aria-label="Proporsi status pesanan"
                >
                    <circle
                        cx="80"
                        cy="80"
                        :r="RADIUS"
                        fill="none"
                        class="stroke-secondary/75"
                        stroke-width="20"
                    />
                    <template v-for="seg in segments" :key="seg.key">
                        <circle
                            v-if="seg.value > 0"
                            cx="80"
                            cy="80"
                            :r="RADIUS"
                            fill="none"
                            :stroke="seg.color"
                            stroke-width="20"
                            :stroke-dasharray="`${seg.dash} ${CIRCUMFERENCE.toFixed(2)}`"
                            class="donut-arc cursor-pointer"
                            :style="{
                                opacity:
                                    focusIndex >= 0 && focusIndex !== seg.idx
                                        ? 0.3
                                        : 1,
                                transform: `rotate(${seg.rotation}deg) scale(${focusIndex === seg.idx ? 1.06 : 1})`,
                            }"
                            @mouseenter="focusIndex = seg.idx"
                            @mouseleave="focusIndex = -1"
                            @click="handlePartClick(seg)"
                        />
                    </template>
                </svg>

                <div
                    class="pointer-events-none absolute inset-0 grid place-content-center px-6 text-center"
                >
                    <b
                        class="text-2xl leading-none font-bold text-foreground tabular-nums"
                    >
                        {{ centerPercent }}%
                    </b>
                    <small
                        class="mt-1 max-w-[100px] truncate text-xs text-muted-foreground"
                    >
                        {{ centerLabel }}
                    </small>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.donut-arc {
    transform-box: fill-box;
    transform-origin: center;
    transition:
        opacity 200ms ease,
        transform 240ms cubic-bezier(0.22, 1, 0.36, 1);
}
</style>
