<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    heatmap: number[][];
}>();

const DAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const DAYPARTS = ['00-08', '08-12', '12-16', '16-24'];

const cardRef = ref<HTMLElement | null>(null);
const hovered = ref<{
    row: number;
    col: number;
    value: number;
    x: number;
    y: number;
} | null>(null);

const matrix = computed<number[][]>(() => {
    if (props.heatmap.length === 4) {
        return props.heatmap;
    }

    return Array.from({ length: 4 }, () => Array.from({ length: 7 }, () => 0));
});

const maxCount = computed(() => Math.max(...matrix.value.flat(), 0));

function heatLevel(value: number): number {
    if (value <= 0 || maxCount.value === 0) {
        return 0;
    }

    return Math.max(1, Math.ceil((value / maxCount.value) * 4));
}

function showTooltip(
    row: number,
    col: number,
    value: number,
    event: MouseEvent | FocusEvent,
): void {
    const cardEl = cardRef.value;
    const targetEl = event.currentTarget as HTMLElement | null;

    if (!cardEl || !targetEl) {
        return;
    }

    const cardRect = cardEl.getBoundingClientRect();
    const cellRect = targetEl.getBoundingClientRect();
    const rawX = cellRect.left - cardRect.left + cellRect.width / 2;
    const padX = Math.min(88, cardRect.width / 2);

    hovered.value = {
        row,
        col,
        value,
        x: Math.max(padX, Math.min(cardRect.width - padX, rawX)),
        y: Math.max(8, cellRect.top - cardRect.top - 42),
    };
}
</script>

<template>
    <section
        ref="cardRef"
        aria-label="Waktu pesanan masuk"
        class="relative rounded-[20px] border border-border bg-card p-4 sm:p-5"
    >
        <header class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold text-foreground">
                Waktu Pesanan Masuk
            </h2>
            <div
                class="flex items-center gap-1 text-xs text-muted-foreground tabular-nums"
                aria-hidden="true"
            >
                <span class="mr-1">0</span>
                <span
                    v-for="lvl in [0, 1, 2, 3, 4]"
                    :key="lvl"
                    class="h-3.5 w-3.5 rounded"
                    :class="`heat-level-${lvl}`"
                />
                <span class="ml-1">
                    {{ maxCount > 0 ? `${maxCount}+` : '0' }}
                </span>
            </div>
        </header>

        <div class="overflow-x-auto pb-1">
            <div
                class="grid min-w-[300px] grid-cols-[44px_repeat(7,minmax(0,1fr))] items-center gap-1.5 sm:grid-cols-[52px_repeat(7,minmax(0,1fr))] sm:gap-[7px]"
                @mouseleave="hovered = null"
            >
                <span />
                <span
                    v-for="day in DAYS"
                    :key="day"
                    class="text-center text-xs text-muted-foreground"
                >
                    {{ day }}
                </span>

                <template v-for="(rowValues, rowIdx) in matrix" :key="rowIdx">
                    <span
                        class="text-xs whitespace-nowrap text-muted-foreground tabular-nums"
                    >
                        {{ DAYPARTS[rowIdx] }}
                    </span>
                    <button
                        v-for="(value, colIdx) in rowValues"
                        :key="`${rowIdx}-${colIdx}`"
                        type="button"
                        :aria-label="`${DAYS[colIdx]} ${DAYPARTS[rowIdx]}: ${value} pesanan`"
                        class="heat-cell h-8 cursor-pointer rounded-[10px] focus-visible:outline-2 focus-visible:outline-primary"
                        :class="`heat-level-${heatLevel(value)}`"
                        @mouseenter="showTooltip(rowIdx, colIdx, value, $event)"
                        @focus="showTooltip(rowIdx, colIdx, value, $event)"
                        @blur="hovered = null"
                    />
                </template>
            </div>
        </div>

        <div
            v-if="hovered"
            class="pointer-events-none absolute top-0 left-0 z-10 rounded-lg border border-border bg-background/95 px-2.5 py-1.5 text-xs whitespace-nowrap shadow-lg"
            :style="{
                transform: `translate3d(${hovered.x.toFixed(1)}px, ${hovered.y.toFixed(1)}px, 0) translateX(-50%)`,
            }"
            aria-hidden="true"
        >
            <b class="font-semibold text-foreground tabular-nums">
                {{ hovered.value }} pesanan
            </b>
            <span class="ml-1 text-muted-foreground">
                ({{ DAYS[hovered.col] }}, {{ DAYPARTS[hovered.row] }})
            </span>
        </div>
    </section>
</template>

<style scoped>
.heat-cell {
    transition:
        background-color 220ms ease,
        box-shadow 140ms ease;
}

.heat-cell:hover {
    box-shadow:
        0 0 0 2px var(--card),
        0 0 0 3.5px var(--primary);
}

.heat-level-0 {
    background-color: color-mix(in srgb, var(--background) 85%, var(--card));
}

.heat-level-1 {
    background-color: color-mix(in srgb, var(--primary) 24%, var(--background));
}

.heat-level-2 {
    background-color: color-mix(in srgb, var(--primary) 46%, var(--background));
}

.heat-level-3 {
    background-color: color-mix(in srgb, var(--primary) 72%, var(--background));
}

.heat-level-4 {
    background-color: var(--primary);
}
</style>
