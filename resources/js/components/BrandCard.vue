<script setup lang="ts">
import { show } from '@/actions/App/Http/Controllers/Main/BrandController';
import { PPOBBrandDataItem } from '@/types/cms/ppob';
import { Link } from '@inertiajs/vue3';
import { ShoppingBag } from 'lucide-vue-next';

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
</script>

<template>
    <Link
        v-if="variant === 'trending'"
        :href="show({ brand: brand.slug }).url"
        prefetch
        class="group relative flex h-[76px] items-center gap-2.5 overflow-hidden rounded-xl border border-border/60 bg-popular p-2 text-popular-foreground shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-primary hover:shadow-md hover:ring-1 hover:shadow-primary/10 hover:ring-primary/50 sm:h-[92px] sm:gap-3.5 sm:p-3"
    >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-gradient-to-r from-transparent via-primary/5 to-primary/15 opacity-0 transition-opacity duration-200 group-hover:opacity-100"
        />

        <!-- Square Thumbnail -->
        <div
            class="relative size-12 shrink-0 overflow-hidden rounded-lg bg-muted ring-1 ring-border/50 min-[400px]:size-14 sm:size-[72px]"
        >
            <img
                v-if="brand.image"
                :src="brand.image"
                :alt="brand.name"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                :loading="props.eager ? 'eager' : 'lazy'"
                :fetchpriority="props.eager ? 'high' : undefined"
                :decoding="props.eager ? 'sync' : 'async'"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center text-muted-foreground"
            >
                <ShoppingBag class="size-6 opacity-30" />
            </div>
        </div>

        <!-- Trending Info -->
        <div class="relative z-10 min-w-0 flex-1">
            <h3
                class="line-clamp-2 text-xs font-semibold text-foreground transition-colors group-hover:text-primary sm:text-sm"
            >
                {{ brand.name }}
            </h3>
            <p
                v-if="brand.category?.name"
                class="mt-0.5 truncate text-[11px] text-muted-foreground sm:text-xs"
            >
                {{ brand.category.name }}
            </p>
        </div>
    </Link>

    <Link
        v-else
        :href="show({ brand: brand.slug }).url"
        prefetch
        class="group relative block aspect-[4/6] w-full overflow-hidden rounded-xl border border-border/50 bg-muted shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-primary hover:shadow-lg hover:ring-2 hover:shadow-primary/15 hover:ring-primary/50"
    >
        <!-- Brand Poster Image -->
        <img
            v-if="brand.image"
            :src="brand.image"
            :alt="brand.name"
            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
            :loading="props.eager ? 'eager' : 'lazy'"
            :fetchpriority="props.eager ? 'high' : undefined"
            :decoding="props.eager ? 'sync' : 'async'"
        />
        <div
            v-else
            class="flex h-full w-full items-center justify-center text-muted-foreground"
        >
            <ShoppingBag class="size-12 opacity-20" />
        </div>

        <!-- Bottom Scrim + Brand Info -->
        <div
            class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/35 to-transparent transition-opacity duration-300"
        />

        <div class="absolute inset-x-0 bottom-0 p-2 sm:p-3">
            <h3
                class="line-clamp-2 text-[11px] leading-snug font-semibold text-white transition-colors group-hover:text-primary min-[380px]:text-xs sm:text-sm"
            >
                {{ brand.name }}
            </h3>
            <p
                v-if="brand.category?.name"
                class="mt-0.5 truncate text-[10px] text-zinc-300 sm:text-[11px]"
            >
                {{ brand.category.name }}
            </p>
        </div>
    </Link>
</template>
