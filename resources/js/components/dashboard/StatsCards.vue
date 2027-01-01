<script setup lang="ts">
import { computed, useId } from 'vue';
import {
    formatIdr,
    formatShortIdr,
    type DashboardAnalytics,
    type DashboardStats,
    type QueueTab,
} from './types';

const props = defineProps<{
    stats: DashboardStats;
    analytics: DashboardAnalytics;
}>();

const emit = defineEmits<{
    (e: 'select-queue', tab: QueueTab): void;
}>();

const sparkGradId = `spark-grad-${useId()}`;

const sparkGeometry = computed(() => {
    const series = props.analytics.monthly.cur.slice(-8);
    const pts = series.length > 0 ? series : [0, 0, 0, 0, 0, 0, 0, 0];
    const isZero = pts.every((value) => value === 0);
    const min = Math.min(...pts) * 0.9;
    const max = Math.max(...pts, 1);
    const span = Math.max(max - min, 1);

    const coords = pts.map((value, index) => {
        const x = 4 + (index * 76) / Math.max(1, pts.length - 1);
        const y = isZero ? 34 : 34 - ((value - min) / span) * 28;

        return [x, y] as const;
    });

    const line = coords
        .map(
            ([x, y], index) =>
                `${index === 0 ? 'M' : 'L'}${x.toFixed(1)} ${y.toFixed(1)}`,
        )
        .join(' ');
    const last = coords[coords.length - 1] ?? [80, 34];

    return {
        line,
        area: `${line} L80 40 L4 40 Z`,
        endX: last[0],
        endY: last[1],
    };
});

const miniBarOffsets = computed(() => {
    const values =
        props.analytics.weeklyManual.length === 4
            ? props.analytics.weeklyManual
            : [0, 0, 0, 0];
    const max = Math.max(...values, 1);
    const isZero = values.every((value) => value === 0);

    return values.map((value, index) => ({
        offset: isZero
            ? 88
            : Math.round((1 - Math.min(1, (value * 0.92) / max)) * 100),
        isLatest: index === values.length - 1,
    }));
});

const readyRing = computed(() => {
    const total = props.stats.waiting + props.stats.ready;
    const share = total > 0 ? Math.min(1, props.stats.ready / total) : 0;
    const circumference = 2 * Math.PI * 17;

    return {
        percent: Math.round(share * 100),
        dash: (share * circumference).toFixed(1),
        circumference: circumference.toFixed(1),
    };
});

const equaliserOffsets = computed(() => {
    const values =
        props.analytics.dailyActivity.length === 10
            ? props.analytics.dailyActivity
            : Array.from({ length: 10 }, () => 0);
    const max = Math.max(...values, 1);
    const isZero = values.every((value) => value === 0);

    return values.map((value, index) => ({
        offset: isZero ? 88 : Math.round((1 - Math.min(1, value / max)) * 100),
        isLatest: index === values.length - 1,
    }));
});
</script>

<template>
    <div class="@container">
        <section
            aria-label="Ringkasan statistik dasbor"
            class="grid grid-cols-1 gap-3 @lg:grid-cols-2 @lg:gap-4 @4xl:grid-cols-4"
        >
            <!-- Total Pendapatan + Sparkline -->
            <article
                class="kpi-tile kpi-tile-primary grid gap-3 rounded-[20px] px-4 pt-4 pb-3.5 sm:px-5 sm:pt-[18px] sm:pb-4"
            >
                <h2 class="text-xs font-semibold text-muted-foreground">
                    Total Pendapatan
                </h2>
                <div class="flex items-end justify-between gap-2 sm:gap-3">
                    <div class="min-w-0">
                        <p
                            class="truncate text-xl leading-tight font-semibold tracking-tight text-foreground tabular-nums 2xl:text-2xl"
                            :title="formatIdr(stats.revenue)"
                        >
                            {{ formatShortIdr(stats.revenue) }}
                        </p>
                        <p
                            class="mt-1.5 truncate text-xs text-muted-foreground tabular-nums"
                        >
                            {{ formatIdr(stats.revenue) }}
                        </p>
                    </div>
                    <svg
                        viewBox="0 0 84 40"
                        class="h-9 w-[68px] shrink-0 overflow-visible 2xl:h-10 2xl:w-[84px]"
                        aria-hidden="true"
                    >
                        <defs>
                            <linearGradient
                                :id="sparkGradId"
                                x1="0"
                                x2="0"
                                y1="0"
                                y2="1"
                            >
                                <stop
                                    offset="0%"
                                    stop-color="var(--primary)"
                                    stop-opacity="0.28"
                                />
                                <stop
                                    offset="100%"
                                    stop-color="var(--primary)"
                                    stop-opacity="0"
                                />
                            </linearGradient>
                        </defs>
                        <path
                            :d="sparkGeometry.area"
                            :fill="`url(#${sparkGradId})`"
                        />
                        <path
                            :d="sparkGeometry.line"
                            fill="none"
                            stroke="var(--primary)"
                            stroke-width="2.2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <circle
                            :cx="sparkGeometry.endX"
                            :cy="sparkGeometry.endY"
                            r="3.2"
                            fill="var(--card)"
                            stroke="var(--primary)"
                            stroke-width="2.2"
                        />
                    </svg>
                </div>
                <button
                    type="button"
                    class="cursor-pointer border-t border-dashed border-border pt-2.5 text-left text-xs font-semibold text-muted-foreground transition-colors hover:text-foreground"
                    @click="emit('select-queue', 'review')"
                >
                    Lihat tinjauan bayar
                </button>
            </article>

            <!-- Tinjauan Pembayaran + MiniBars -->
            <article
                class="kpi-tile kpi-tile-orange grid gap-3 rounded-[20px] px-4 pt-4 pb-3.5 sm:px-5 sm:pt-[18px] sm:pb-4"
            >
                <h2 class="text-xs font-semibold text-muted-foreground">
                    Tinjauan Pembayaran
                </h2>
                <div class="flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p
                            class="text-2xl leading-tight font-semibold tracking-tight text-orange-400 tabular-nums"
                        >
                            {{ stats.paymentReview }}
                        </p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            Menunggu validasi
                        </p>
                    </div>
                    <span
                        class="flex h-[42px] shrink-0 items-stretch gap-[5px]"
                        aria-hidden="true"
                    >
                        <span
                            v-for="(bar, idx) in miniBarOffsets"
                            :key="idx"
                            class="relative w-[13px] overflow-hidden rounded-[5px] bg-secondary/70"
                        >
                            <span
                                class="bar-fill absolute inset-0 rounded-[5px]"
                                :class="
                                    bar.isLatest
                                        ? 'bg-orange-500'
                                        : 'bg-muted-foreground/35'
                                "
                                :style="{
                                    transform: `translateY(${bar.offset}%)`,
                                }"
                            />
                        </span>
                    </span>
                </div>
                <button
                    type="button"
                    class="cursor-pointer border-t border-dashed border-border pt-2.5 text-left text-xs font-semibold text-muted-foreground transition-colors hover:text-foreground"
                    @click="emit('select-queue', 'review')"
                >
                    Buka antrean validasi
                </button>
            </article>

            <!-- Siap Kirim Gift + MiniRing -->
            <article
                class="kpi-tile kpi-tile-green grid gap-3 rounded-[20px] px-4 pt-4 pb-3.5 sm:px-5 sm:pt-[18px] sm:pb-4"
            >
                <h2 class="text-xs font-semibold text-muted-foreground">
                    Siap Kirim Gift
                </h2>
                <div class="flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p
                            class="text-2xl leading-tight font-semibold tracking-tight text-green-400 tabular-nums"
                        >
                            {{ stats.ready }}
                        </p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            Melewati 7 hari
                        </p>
                    </div>
                    <span
                        class="relative inline-block h-[46px] w-[46px] shrink-0"
                        aria-hidden="true"
                    >
                        <svg
                            viewBox="0 0 44 44"
                            class="h-full w-full -rotate-90"
                        >
                            <circle
                                cx="22"
                                cy="22"
                                r="17"
                                fill="none"
                                stroke-width="5"
                                class="stroke-secondary/80"
                            />
                            <circle
                                cx="22"
                                cy="22"
                                r="17"
                                fill="none"
                                stroke-width="5"
                                stroke="#22c55e"
                                stroke-linecap="round"
                                :stroke-dasharray="`${readyRing.dash} ${readyRing.circumference}`"
                            />
                        </svg>
                        <b
                            class="absolute inset-0 grid place-items-center text-[11px] font-semibold text-foreground tabular-nums"
                        >
                            {{ readyRing.percent }}%
                        </b>
                    </span>
                </div>
                <button
                    type="button"
                    class="cursor-pointer border-t border-dashed border-border pt-2.5 text-left text-xs font-semibold text-muted-foreground transition-colors hover:text-foreground"
                    @click="emit('select-queue', 'waiting')"
                >
                    Lihat masa tunggu
                </button>
            </article>

            <!-- Belum Diproses + Equaliser -->
            <article
                class="kpi-tile grid gap-3 rounded-[20px] px-4 pt-4 pb-3.5 sm:px-5 sm:pt-[18px] sm:pb-4"
            >
                <h2 class="text-xs font-semibold text-muted-foreground">
                    Belum Diproses
                </h2>
                <div class="flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p
                            class="text-2xl leading-tight font-semibold tracking-tight text-foreground tabular-nums"
                        >
                            {{ stats.notProcessed }}
                        </p>
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            Menunggu pertemanan
                        </p>
                    </div>
                    <span
                        class="flex h-[42px] shrink-0 items-stretch gap-[3px]"
                        aria-hidden="true"
                    >
                        <span
                            v-for="(bar, idx) in equaliserOffsets"
                            :key="idx"
                            class="relative w-[5px] overflow-hidden rounded-[3px] bg-secondary/70"
                        >
                            <span
                                class="bar-fill absolute inset-0 rounded-[3px]"
                                :class="
                                    bar.isLatest
                                        ? 'bg-primary'
                                        : 'bg-primary/45'
                                "
                                :style="{
                                    transform: `translateY(${bar.offset}%)`,
                                }"
                            />
                        </span>
                    </span>
                </div>
                <button
                    type="button"
                    class="cursor-pointer border-t border-dashed border-border pt-2.5 text-left text-xs font-semibold text-muted-foreground transition-colors hover:text-foreground"
                    @click="emit('select-queue', 'notProcessed')"
                >
                    Lihat pesanan baru
                </button>
            </article>
        </section>
    </div>
</template>

<style scoped>
.kpi-tile {
    background-color: var(--card);
    border: 1px solid var(--border);
    transition:
        transform 240ms cubic-bezier(0.22, 1, 0.36, 1),
        border-color 180ms ease;
}

.kpi-tile:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--border) 75%, var(--foreground));
}

.kpi-tile-primary {
    background-color: color-mix(in srgb, var(--primary) 6%, var(--card));
    border-color: color-mix(in srgb, var(--primary) 28%, var(--border));
}

.kpi-tile-orange {
    background-color: color-mix(in srgb, #f97316 5%, var(--card));
    border-color: color-mix(in srgb, #f97316 26%, var(--border));
}

.kpi-tile-green {
    background-color: color-mix(in srgb, #22c55e 5%, var(--card));
    border-color: color-mix(in srgb, #22c55e 26%, var(--border));
}

.bar-fill {
    transition: transform 520ms cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
