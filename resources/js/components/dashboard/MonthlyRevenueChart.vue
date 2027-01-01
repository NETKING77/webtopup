<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { formatIdr, formatShortIdr, type DashboardAnalytics } from './types';

const props = defineProps<{
    analytics: DashboardAnalytics;
}>();

const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];
const PLOT_HEIGHT = 228;

const selectedYear = ref<'cur' | 'prev'>('cur');
const pinnedMonth = ref(props.analytics.currentMonthIndex);
const shownMonth = ref(props.analytics.currentMonthIndex);
const colsRef = ref<HTMLDivElement | null>(null);
const colsWidth = ref(0);
const btnRefs = ref<(HTMLButtonElement | null)[]>([]);

let resizeObserver: ResizeObserver | null = null;

onMounted(() => {
    if (!colsRef.value) {
        return;
    }

    colsWidth.value = colsRef.value.clientWidth;
    resizeObserver = new ResizeObserver((entries) => {
        const entry = entries[0];
        if (entry) {
            colsWidth.value = entry.contentRect.width;
        }
    });
    resizeObserver.observe(colsRef.value);
});

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
});

const series = computed(() =>
    selectedYear.value === 'cur'
        ? props.analytics.monthly.cur
        : props.analytics.monthly.prev,
);

const orderSeries = computed(() =>
    selectedYear.value === 'cur'
        ? props.analytics.monthly.ordersCur
        : props.analytics.monthly.ordersPrev,
);

const isAllZero = computed(() => series.value.every((value) => value === 0));

const axisMax = computed(() => {
    const peak = Math.max(
        ...props.analytics.monthly.cur,
        ...props.analytics.monthly.prev,
        0,
    );

    if (peak <= 0) {
        return 4_000_000;
    }

    const padded = peak * 1.1;
    const magnitude = 10 ** Math.floor(Math.log10(padded));
    const niceSteps = [1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10];
    const targetPerTick = padded / 4;
    const normalized = targetPerTick / magnitude;
    const chosen =
        niceSteps.find((step) => step >= normalized) ?? Math.ceil(normalized);

    return Math.max(4_000, Math.round(chosen * magnitude) * 4);
});

const yTicks = computed(() =>
    [0, 1, 2, 3, 4].map((index) => {
        const value = axisMax.value * (1 - index / 4);

        return {
            value,
            label:
                value < 1 ? 'Rp 0' : formatShortIdr(value).replace(/^Rp /, ''),
        };
    }),
);

const yearTotal = computed(() =>
    series.value.reduce((sum, value) => sum + value, 0),
);

const activeMonthsCount = computed(() => {
    if (selectedYear.value === 'cur') {
        return Math.max(1, props.analytics.currentMonthIndex + 1);
    }

    return 12;
});

const averageRevenue = computed(
    () => yearTotal.value / activeMonthsCount.value,
);

const averageLineY = computed(() =>
    Math.round(
        PLOT_HEIGHT * (1 - Math.min(1, averageRevenue.value / axisMax.value)),
    ),
);

const fillOffset = (value: number): number => {
    if (isAllZero.value || value <= 0) {
        return 100;
    }

    return (1 - Math.min(1, value / axisMax.value)) * 100;
};

const activeValue = computed(() => series.value[shownMonth.value] ?? 0);
const activeOrders = computed(() => orderSeries.value[shownMonth.value] ?? 0);
const activeFillY = computed(() => fillOffset(activeValue.value));

const yoyRatio = computed<number | null>(() => {
    if (selectedYear.value !== 'cur') {
        return null;
    }

    const previous = props.analytics.monthly.prev[shownMonth.value] ?? 0;

    if (previous <= 0) {
        return null;
    }

    return (activeValue.value - previous) / previous;
});

const yearLabel = computed(() =>
    selectedYear.value === 'cur'
        ? props.analytics.currentYear
        : props.analytics.previousYear,
);

const tooltipStyle = computed(() => {
    const barTop = (PLOT_HEIGHT * activeFillY.value) / 100;
    const tipY = Math.max(-8, barTop - 98);
    const shiftX = -(10 + (shownMonth.value / 11) * 80);
    const width = colsWidth.value || 480;
    const colW = width / 12;
    const anchorX = shownMonth.value * colW + colW / 2;

    return {
        transform: `translate3d(${anchorX.toFixed(1)}px, ${tipY.toFixed(1)}px, 0) translateX(${shiftX.toFixed(1)}%)`,
    };
});

function selectMonth(index: number): void {
    pinnedMonth.value = index;
    shownMonth.value = index;
}

function handleMonthKeydown(index: number, event: KeyboardEvent): void {
    let next = -1;

    if (event.key === 'ArrowRight') {
        next = index + 1;
    } else if (event.key === 'ArrowLeft') {
        next = index - 1;
    } else if (event.key === 'Home') {
        next = 0;
    } else if (event.key === 'End') {
        next = 11;
    }

    if (next < 0 || next > 11) {
        return;
    }

    event.preventDefault();
    selectMonth(next);
    btnRefs.value[next]?.focus();
}
</script>

<template>
    <section
        aria-label="Pendapatan bulanan"
        class="rounded-[20px] border border-border bg-card p-4 sm:p-5"
    >
        <header class="mb-4 flex flex-wrap items-center gap-x-3 gap-y-2">
            <h2 class="text-sm font-semibold text-foreground">
                Pendapatan Bulanan
            </h2>
            <span class="text-xs text-muted-foreground tabular-nums">
                {{ formatIdr(yearTotal) }} ({{ yearLabel }})
            </span>

            <div class="ml-auto">
                <div
                    class="seg-control text-xs"
                    role="group"
                    aria-label="Pilih tahun"
                >
                    <span
                        class="seg-pill-wrap"
                        style="width: calc((100% - 6px) / 2)"
                        aria-hidden="true"
                    >
                        <span
                            class="seg-pill"
                            :style="{
                                transform: `translateX(${selectedYear === 'prev' ? 0 : 100}%)`,
                            }"
                        />
                    </span>
                    <button
                        type="button"
                        :aria-pressed="selectedYear === 'prev'"
                        class="relative z-[1] h-7 cursor-pointer px-3 text-xs font-semibold transition-opacity"
                        :class="
                            selectedYear === 'prev'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="selectedYear = 'prev'"
                    >
                        {{ analytics.previousYear }}
                    </button>
                    <button
                        type="button"
                        :aria-pressed="selectedYear === 'cur'"
                        class="relative z-[1] h-7 cursor-pointer px-3 text-xs font-semibold transition-opacity"
                        :class="
                            selectedYear === 'cur'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="selectedYear = 'cur'"
                    >
                        {{ analytics.currentYear }}
                    </button>
                </div>
            </div>
        </header>

        <div class="-mx-1 overflow-x-auto px-1">
            <div class="relative min-w-[460px] pb-7">
                <div class="relative" :style="{ height: `${PLOT_HEIGHT}px` }">
                    <!-- Y-axis dashed gridlines -->
                    <div
                        class="pointer-events-none absolute inset-0 flex flex-col justify-between"
                        aria-hidden="true"
                    >
                        <div
                            v-for="(tick, idx) in yTicks"
                            :key="idx"
                            class="relative h-0 pl-14"
                        >
                            <span
                                class="block border-t border-dashed border-border/75"
                            />
                            <span
                                class="absolute -top-2 left-0 w-12 text-right text-xs text-muted-foreground tabular-nums"
                            >
                                {{ tick.label }}
                            </span>
                        </div>
                    </div>

                    <!-- Dashed average line -->
                    <div
                        v-if="!isAllZero"
                        class="pointer-events-none absolute top-0 right-0 left-14 z-[2] h-0 border-t-[1.5px] border-dashed border-orange-400/90 transition-transform duration-500"
                        :style="{ transform: `translateY(${averageLineY}px)` }"
                        aria-hidden="true"
                    >
                        <span
                            class="absolute -top-[21px] right-0 rounded-md bg-orange-500/15 px-2 py-0.5 text-xs font-semibold text-orange-400 tabular-nums"
                        >
                            rata-rata {{ formatShortIdr(averageRevenue) }}
                        </span>
                    </div>

                    <!-- 12 Columns + Gliding Lens + Gliding Tooltip -->
                    <div
                        ref="colsRef"
                        role="group"
                        :aria-label="`Pendapatan bulanan ${yearLabel}`"
                        class="absolute inset-y-0 right-0 left-14 grid grid-cols-12"
                        @mouseleave="shownMonth = pinnedMonth"
                    >
                        <!-- Gliding Lens -->
                        <div
                            class="lens-track pointer-events-none absolute inset-y-0 left-0 z-[1] flex justify-center"
                            :class="{ 'opacity-0': isAllZero }"
                            style="width: calc(100% / 12)"
                            :style="{
                                transform: `translateX(${shownMonth * 100}%)`,
                            }"
                            aria-hidden="true"
                        >
                            <span
                                class="relative h-full w-[min(28px,66%)] overflow-hidden rounded-full"
                            >
                                <span
                                    class="lens-bar lens-fill absolute inset-0 rounded-full"
                                    :style="{
                                        transform: `translateY(${activeFillY.toFixed(1)}%)`,
                                    }"
                                >
                                    <span
                                        class="absolute top-[7px] left-1/2 -ml-1 h-2 w-2 rounded-full bg-white"
                                    />
                                </span>
                            </span>
                        </div>

                        <!-- 12 Hatched Bars -->
                        <button
                            v-for="(monthLabel, idx) in MONTHS"
                            :key="monthLabel"
                            :ref="
                                (el) => {
                                    btnRefs[idx] =
                                        el as HTMLButtonElement | null;
                                }
                            "
                            type="button"
                            :tabindex="idx === pinnedMonth ? 0 : -1"
                            :aria-label="`${monthLabel} ${yearLabel}: ${formatIdr(series[idx] ?? 0)}`"
                            class="relative flex h-full cursor-pointer justify-center rounded-lg focus-visible:outline-2 focus-visible:outline-primary"
                            @mouseenter="shownMonth = idx"
                            @focus="shownMonth = idx"
                            @click="selectMonth(idx)"
                            @keydown="handleMonthKeydown(idx, $event)"
                        >
                            <span
                                class="relative h-full w-[min(28px,66%)] overflow-hidden rounded-full"
                            >
                                <span
                                    class="hatch-bar bar-fill absolute inset-0 rounded-full"
                                    :style="{
                                        transform: `translateY(${fillOffset(series[idx] ?? 0).toFixed(1)}%)`,
                                    }"
                                />
                            </span>
                            <span
                                class="absolute -bottom-6 text-xs transition-colors"
                                :class="
                                    idx === shownMonth
                                        ? 'font-semibold text-foreground'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ monthLabel }}
                            </span>
                        </button>

                        <!-- Gliding Tooltip -->
                        <div
                            v-if="!isAllZero"
                            class="chart-tooltip pointer-events-none absolute top-0 left-0 z-[3] min-w-[172px] rounded-xl border border-border bg-background/95 px-3 py-2.5 text-xs shadow-lg"
                            :style="tooltipStyle"
                            aria-hidden="true"
                        >
                            <div class="mb-1.5 font-semibold text-foreground">
                                {{ MONTHS[shownMonth] }} {{ yearLabel }}
                            </div>
                            <div class="grid gap-1 tabular-nums">
                                <div class="flex justify-between gap-4">
                                    <span class="text-muted-foreground">
                                        Pendapatan
                                    </span>
                                    <b class="font-semibold text-foreground">
                                        {{ formatIdr(activeValue) }}
                                    </b>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <span class="text-muted-foreground">
                                        Pesanan
                                    </span>
                                    <b class="font-semibold text-foreground">
                                        {{ activeOrders }}
                                    </b>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <span class="text-muted-foreground">
                                        vs tahun lalu
                                    </span>
                                    <b
                                        class="font-semibold"
                                        :class="
                                            yoyRatio === null
                                                ? 'text-muted-foreground'
                                                : yoyRatio >= 0
                                                  ? 'text-green-400'
                                                  : 'text-orange-400'
                                        "
                                    >
                                        {{
                                            yoyRatio === null
                                                ? '-'
                                                : `${yoyRatio >= 0 ? '+' : ''}${(yoyRatio * 100).toFixed(1)}%`
                                        }}
                                    </b>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Empty State Overlay -->
                    <div
                        v-if="isAllZero"
                        class="pointer-events-none absolute inset-0 left-14 flex items-center justify-center"
                    >
                        <span
                            class="rounded-lg border border-border bg-background px-3 py-1.5 text-xs text-muted-foreground"
                        >
                            Belum ada transaksi dibayar di tahun
                            {{ yearLabel }}.
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.seg-control {
    position: relative;
    display: inline-grid;
    grid-auto-flow: column;
    grid-auto-columns: 1fr;
    border-radius: 999px;
    padding: 3px;
    background-color: var(--background);
    border: 1px solid var(--border);
}

.seg-pill-wrap {
    pointer-events: none;
    position: absolute;
    inset-block: 3px;
    left: 3px;
}

.seg-pill {
    display: block;
    height: 100%;
    border-radius: 999px;
    background-color: var(--secondary);
    border: 1px solid color-mix(in srgb, var(--border) 80%, var(--foreground));
    transition: transform 340ms cubic-bezier(0.16, 1, 0.3, 1);
}

.hatch-bar {
    background:
        repeating-linear-gradient(
            -45deg,
            color-mix(in srgb, var(--primary) 26%, transparent) 0 2px,
            transparent 2px 7px
        ),
        color-mix(in srgb, var(--primary) 7%, transparent);
}

.lens-bar {
    background: linear-gradient(
        180deg,
        color-mix(in srgb, var(--primary) 82%, #ffffff),
        var(--primary) 42%,
        color-mix(in srgb, var(--primary) 72%, #000000)
    );
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28);
}

.lens-track,
.lens-fill,
.chart-tooltip {
    transition: transform 360ms cubic-bezier(0.16, 1, 0.3, 1);
}

.bar-fill {
    transition: transform 480ms cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
