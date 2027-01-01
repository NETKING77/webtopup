<script setup lang="ts">
import { computed, useId } from 'vue';
import type { DashboardStats } from './types';

const props = defineProps<{
    stats: DashboardStats;
}>();

const gaugeGradId = `gauge-grad-${useId()}`;
const TICKS = 31;

const totalOrders = computed(
    () =>
        props.stats.paymentReview +
        props.stats.notProcessed +
        props.stats.waiting +
        props.stats.ready +
        props.stats.gifted,
);

const completionScore = computed(() => {
    if (totalOrders.value <= 0) {
        return 0;
    }

    return Math.round((props.stats.gifted / totalOrders.value) * 100);
});

const litTickIndex = computed(() =>
    completionScore.value > 0
        ? Math.round((completionScore.value / 100) * (TICKS - 1))
        : -1,
);

const tickLines = Array.from({ length: TICKS }, (_, index) => {
    const angle = Math.PI - (index / (TICKS - 1)) * Math.PI;
    const innerRadius = 104;
    const outerRadius = index % 5 === 0 ? 113 : 109;

    return {
        x1: Number((120 + innerRadius * Math.cos(angle)).toFixed(1)),
        y1: Number((125 - innerRadius * Math.sin(angle)).toFixed(1)),
        x2: Number((120 + outerRadius * Math.cos(angle)).toFixed(1)),
        y2: Number((125 - outerRadius * Math.sin(angle)).toFixed(1)),
    };
});

const arcMetrics = computed(() => {
    const totalLength = Math.PI * 90;
    const filledLength = (completionScore.value / 100) * totalLength;
    const angle = Math.PI - (completionScore.value / 100) * Math.PI;

    return {
        totalLength: totalLength.toFixed(1),
        filledLength: filledLength.toFixed(1),
        knobX: Number((120 + 90 * Math.cos(angle)).toFixed(1)),
        knobY: Number((125 - 90 * Math.sin(angle)).toFixed(1)),
    };
});
</script>

<template>
    <section
        aria-label="Rasio penyelesaian pesanan"
        class="gauge-card flex flex-col justify-between rounded-[20px] p-4 sm:p-5"
    >
        <div class="mb-2 flex items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-foreground">
                Rasio Penyelesaian
            </h2>
            <span class="text-xs text-muted-foreground">Gift &amp; Manual</span>
        </div>

        <div class="relative mx-auto my-2 w-full max-w-[270px]">
            <svg
                viewBox="0 0 240 136"
                class="block h-auto w-full overflow-visible"
                role="img"
                :aria-label="`Rasio penyelesaian ${completionScore}%`"
            >
                <defs>
                    <linearGradient
                        :id="gaugeGradId"
                        x1="0"
                        x2="1"
                        y1="0"
                        y2="0"
                    >
                        <stop
                            offset="0%"
                            stop-color="var(--primary)"
                            stop-opacity="0.7"
                        />
                        <stop offset="60%" stop-color="var(--primary)" />
                        <stop offset="100%" stop-color="var(--chart-2)" />
                    </linearGradient>
                </defs>

                <g>
                    <line
                        v-for="(tick, idx) in tickLines"
                        :key="idx"
                        :x1="tick.x1"
                        :y1="tick.y1"
                        :x2="tick.x2"
                        :y2="tick.y2"
                        stroke="var(--primary)"
                        stroke-width="2"
                        stroke-linecap="round"
                        :opacity="idx <= litTickIndex ? 0.9 : 0.16"
                        class="transition-opacity duration-300"
                    />
                </g>

                <path
                    d="M30 125 A90 90 0 0 1 210 125"
                    fill="none"
                    class="stroke-secondary/75"
                    stroke-width="16"
                    stroke-linecap="round"
                />
                <path
                    d="M30 125 A90 90 0 0 1 210 125"
                    fill="none"
                    :stroke="`url(#${gaugeGradId})`"
                    stroke-width="16"
                    stroke-linecap="round"
                    :stroke-dasharray="`${arcMetrics.filledLength} ${arcMetrics.totalLength}`"
                    class="transition-all duration-500"
                />
                <circle
                    r="10"
                    :cx="arcMetrics.knobX"
                    :cy="arcMetrics.knobY"
                    fill="var(--card)"
                    stroke="var(--primary)"
                    stroke-width="3"
                />
                <circle
                    r="4"
                    :cx="arcMetrics.knobX"
                    :cy="arcMetrics.knobY"
                    fill="var(--primary)"
                />
            </svg>

            <div class="absolute inset-x-0 bottom-0 grid justify-items-center">
                <b
                    class="text-2xl leading-none font-semibold tracking-tight text-foreground tabular-nums sm:text-[32px]"
                >
                    {{ completionScore }}%
                </b>
                <small class="mt-1 text-xs text-muted-foreground tabular-nums">
                    dari {{ totalOrders }} pesanan
                </small>
            </div>
        </div>

        <div
            class="mt-4 grid grid-cols-1 gap-2 border-t border-border/70 pt-3.5 min-[320px]:grid-cols-2 sm:gap-2.5"
        >
            <div
                class="rounded-xl border border-border/70 bg-background/60 p-2.5"
            >
                <div class="text-xs text-muted-foreground">Masa Tunggu</div>
                <div
                    class="mt-0.5 text-lg font-bold text-foreground tabular-nums"
                >
                    {{ stats.waiting }}
                </div>
                <div class="text-xs text-muted-foreground">Hitung 7 hari</div>
            </div>
            <div
                class="rounded-xl border border-border/70 bg-background/60 p-2.5"
            >
                <div class="text-xs text-muted-foreground">Terkirim</div>
                <div
                    class="mt-0.5 text-lg font-bold text-teal-400 tabular-nums"
                >
                    {{ stats.gifted }}
                </div>
                <div class="text-xs text-muted-foreground">Selesai</div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.gauge-card {
    background-color: color-mix(in srgb, var(--primary) 7%, var(--card));
    border: 1px solid color-mix(in srgb, var(--primary) 26%, var(--border));
}
</style>
