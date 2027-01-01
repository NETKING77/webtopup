<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { Star } from 'lucide-vue-next';

defineProps<{
    rating: number;
    totalReviews: number;
}>();

const { numberLocale, t } = useLocale();
</script>

<template>
    <div
        class="flex flex-col items-start justify-center gap-1.5 rounded-xl border border-border/40 bg-storefront-card/50 p-4 text-card-foreground shadow-2xl"
    >
        <div class="text-sm font-semibold tracking-wide">
            {{ t('brand.reviewsAndRating') }}
        </div>
        <div class="flex items-baseline gap-3.5">
            <div class="text-[40px] leading-none font-bold xl:text-[46px]">
                {{ rating.toFixed(2) }}
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-0.5">
                    <Star
                        v-for="i in 5"
                        :key="i"
                        class="size-5 fill-warning text-warning xl:size-6"
                    />
                </div>
                <p class="mt-1 text-xs font-medium text-muted-foreground">
                    {{
                        t('brand.basedOnReviews', {
                            count: totalReviews.toLocaleString(numberLocale),
                        })
                    }}
                </p>
            </div>
        </div>
    </div>
</template>
