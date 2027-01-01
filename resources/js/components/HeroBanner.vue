<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { SliderDataItem } from '@/types/cms/web';
import { onMounted, onUnmounted, ref } from 'vue';

const { t } = useLocale();

interface Props {
    slides: SliderDataItem[];
    autoplay?: boolean;
    interval?: number;
}

const props = withDefaults(defineProps<Props>(), {
    autoplay: true,
    interval: 5000,
});

const currentSlide = ref(0);
let autoplayTimer: ReturnType<typeof setInterval> | null = null;

const nextSlide = () => {
    currentSlide.value = (currentSlide.value + 1) % props.slides.length;
};

const prevSlide = () => {
    currentSlide.value =
        currentSlide.value === 0
            ? props.slides.length - 1
            : currentSlide.value - 1;
};

const goToSlide = (index: number) => {
    currentSlide.value = index;
};

const startAutoplay = () => {
    stopAutoplay();
    if (props.autoplay && props.slides.length > 1) {
        autoplayTimer = setInterval(nextSlide, props.interval);
    }
};

const stopAutoplay = () => {
    if (autoplayTimer) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
    }
};

onMounted(() => {
    startAutoplay();
});

onUnmounted(() => {
    stopAutoplay();
});
</script>

<template>
    <div
        class="group/hero relative overflow-hidden rounded-2xl border border-border/40 bg-muted/70 shadow-2xl"
        @mouseenter="stopAutoplay"
        @mouseleave="startAutoplay"
    >
        <!-- Slides -->
        <div class="relative isolate grid w-full">
            <div
                v-for="(slide, index) in slides"
                :key="slide.id"
                :aria-hidden="index !== currentSlide"
                class="col-start-1 row-start-1 flex items-center justify-center transition-opacity duration-500"
                :class="
                    index === currentSlide
                        ? 'z-10 opacity-100'
                        : 'pointer-events-none z-0 opacity-0'
                "
            >
                <img
                    :src="slide.image"
                    :alt="slide.title"
                    class="block h-auto w-full"
                    :loading="index === 0 ? 'eager' : 'lazy'"
                    :fetchpriority="index === 0 ? 'high' : 'auto'"
                    :decoding="index === 0 ? 'sync' : 'async'"
                />
            </div>
        </div>

        <!-- Navigation Arrows -->
        <button
            v-if="slides.length > 1"
            type="button"
            :aria-label="t('hero.prevSlide')"
            class="absolute top-1/2 left-2.5 flex size-8 -translate-y-1/2 items-center justify-center rounded-full border border-white/15 bg-black/45 text-white shadow-md backdrop-blur-sm transition-all duration-200 hover:border-primary hover:bg-primary hover:text-primary-foreground sm:left-4 sm:size-10"
            @click="prevSlide"
        >
            <svg
                aria-hidden="true"
                class="size-4 sm:size-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 19l-7-7 7-7"
                />
            </svg>
        </button>

        <button
            v-if="slides.length > 1"
            type="button"
            :aria-label="t('hero.nextSlide')"
            class="absolute top-1/2 right-2.5 flex size-8 -translate-y-1/2 items-center justify-center rounded-full border border-white/15 bg-black/45 text-white shadow-md backdrop-blur-sm transition-all duration-200 hover:border-primary hover:bg-primary hover:text-primary-foreground sm:right-4 sm:size-10"
            @click="nextSlide"
        >
            <svg
                aria-hidden="true"
                class="size-4 sm:size-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M9 5l7 7-7 7"
                />
            </svg>
        </button>

        <!-- Indicators -->
        <div
            v-if="slides.length > 1"
            class="absolute bottom-2 left-1/2 flex -translate-x-1/2 items-center gap-1 rounded-full bg-black/35 px-2 py-0.5 opacity-80 backdrop-blur-sm transition-opacity duration-200 group-hover/hero:opacity-100 sm:bottom-3"
        >
            <button
                v-for="(slide, index) in slides"
                :key="`indicator-${slide.id}`"
                type="button"
                :aria-label="t('hero.showSlide', { index: index + 1 })"
                :aria-current="index === currentSlide ? 'true' : undefined"
                class="flex min-h-5 min-w-5 items-center justify-center rounded-full p-1"
                @click="goToSlide(index)"
            >
                <span
                    class="block h-1.5 rounded-full transition-[width,background-color] duration-200"
                    :class="
                        index === currentSlide
                            ? 'w-7 bg-primary'
                            : 'w-2 bg-white/55 hover:bg-white/85'
                    "
                />
            </button>
        </div>
    </div>
</template>
