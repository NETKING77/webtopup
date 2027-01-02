<script setup lang="ts">
import { show } from '@/actions/App/Http/Controllers/Main/BrandController';
import { PPOBBrandDataItem } from '@/types/cms/ppob';
import { Link } from '@inertiajs/vue3';
import { ShoppingBag } from 'lucide-vue-next';
import { nextTick, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        brand: PPOBBrandDataItem;
        eager?: boolean;
        variant?: 'poster' | 'trending';
    }>(),
    {
        eager: false,
        variant: 'poster',
    },
);

const trendingImgRef = ref<HTMLImageElement | null>(null);
const trendingAspectRatio = ref<string | undefined>(undefined);

const syncTrendingRatio = (img: HTMLImageElement | null) => {
    if (!img || img.naturalWidth <= 0 || img.naturalHeight <= 0) {
        return;
    }

    const ratio = Math.min(
        Math.max(img.naturalWidth / img.naturalHeight, 0.5),
        1.5,
    );
    trendingAspectRatio.value = `${ratio}`;
};

const handleTrendingImageLoad = (event: Event) => {
    syncTrendingRatio(event.target as HTMLImageElement | null);
};

onMounted(() => {
    if (trendingImgRef.value?.complete) {
        syncTrendingRatio(trendingImgRef.value);
    }
});

watch(
    () => props.brand.image,
    () => {
        trendingAspectRatio.value = undefined;
        nextTick(() => {
            if (trendingImgRef.value?.complete) {
                syncTrendingRatio(trendingImgRef.value);
            }
        });
    },
);
</script>

<template>
    <Link
        v-if="variant === 'trending'"
        :href="show({ brand: brand.slug }).url"
        prefetch
        class="bg-pattern-dots group relative flex h-[76px] items-center gap-2.5 overflow-hidden rounded-xl border border-border/60 bg-popular p-2 text-popular-foreground shadow-sm transition-all duration-200 hover:shadow-md hover:ring-2 hover:shadow-primary/15 hover:ring-primary hover:ring-offset-2 hover:ring-offset-background focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none active:ring-2 active:ring-primary active:ring-offset-2 active:ring-offset-background sm:h-[96px] sm:gap-3.5 sm:p-3"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-primary/5 to-primary/15 opacity-0 transition-opacity duration-200 group-hover:opacity-100"
        />

        <!-- Adaptive Thumbnail -->
        <div
            class="relative aspect-[2/3] h-14 shrink-0 overflow-hidden rounded-xl bg-muted ring-1 ring-border/50 sm:h-[72px]"
            :style="
                brand.image && trendingAspectRatio
                    ? { aspectRatio: trendingAspectRatio }
                    : undefined
            "
        >
            <img
                v-if="brand.image"
                ref="trendingImgRef"
                :src="brand.image"
                :alt="brand.name"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                :loading="props.eager ? 'eager' : 'lazy'"
                :fetchpriority="props.eager ? 'high' : undefined"
                :decoding="props.eager ? 'sync' : 'async'"
                @load="handleTrendingImageLoad"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center text-muted-foreground"
            >
                <ShoppingBag class="size-5 opacity-30 sm:size-6" />
            </div>
        </div>

        <!-- Trending Info -->
        <div class="relative z-10 min-w-0 flex-1">
            <h3
                class="line-clamp-2 text-xs leading-snug font-semibold text-popular-foreground sm:text-sm"
            >
                {{ brand.name }}
            </h3>
            <p
                v-if="brand.category?.name"
                class="mt-0.5 truncate text-[10px] text-muted-foreground sm:text-xs"
            >
                {{ brand.category.name }}
            </p>
        </div>
    </Link>

    <Link
        v-else
        :href="show({ brand: brand.slug }).url"
        prefetch
        class="group relative block aspect-[2/3] w-full overflow-hidden rounded-xl border border-border/50 bg-muted shadow-md transition-all duration-200 hover:-translate-y-1 hover:shadow-lg hover:ring-2 hover:shadow-primary/15 hover:ring-primary hover:ring-offset-2 hover:ring-offset-background focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none active:ring-2 active:ring-primary active:ring-offset-2 active:ring-offset-background"
    >
        <!-- Brand Poster Full Image -->
        <img
            v-if="brand.image"
            :src="brand.image"
            :alt="brand.name"
            class="h-full w-full object-cover object-center transition-transform duration-300 group-hover:scale-105 group-focus-visible:scale-105"
            :loading="props.eager ? 'eager' : 'lazy'"
            :fetchpriority="props.eager ? 'high' : undefined"
            :decoding="props.eager ? 'sync' : 'async'"
        />
        <div
            v-else
            class="flex h-full w-full items-center justify-center text-muted-foreground"
        >
            <ShoppingBag class="size-10 opacity-20" />
        </div>

        <!-- Hover Gradient Scrim -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/65 via-black/25 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100 group-focus-visible:opacity-100"
        />

        <!-- Hover Brand Info Overlay -->
        <div
            class="pointer-events-none absolute inset-x-0 bottom-0 z-10 translate-y-2 p-2.5 opacity-0 transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100 sm:p-3.5"
        >
            <h3
                class="line-clamp-2 text-xs leading-snug font-semibold text-white drop-shadow-sm sm:text-sm"
            >
                {{ brand.name }}
            </h3>
            <p
                v-if="brand.category?.name"
                class="mt-0.5 truncate text-[10px] text-white/80 drop-shadow-sm sm:text-xs"
            >
                {{ brand.category.name }}
            </p>
        </div>
    </Link>
</template>
