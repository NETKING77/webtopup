<script setup lang="ts">
import { Star } from 'lucide-vue-next';

defineProps<{
    rating: number;
    totalReviews: number;
}>();
</script>

<template>
    <div class="rounded-xl border border-border/50 bg-card/60 p-4 shadow-xl">
        <h3 class="mb-2.5 text-sm font-semibold text-foreground">
            Ulasan dan rating
        </h3>

        <div class="flex items-center gap-3">
            <div class="text-3xl font-bold text-foreground sm:text-4xl">
                {{ rating.toFixed(2) }}
            </div>
            <div class="flex-1">
                <div class="mb-1 flex gap-1">
                    <Star
                        v-for="i in 5"
                        :key="i"
                        class="size-4 fill-warning text-warning sm:size-5"
                    />
                </div>
                <p class="text-xs text-muted-foreground">
                    Berdasarkan total {{ totalReviews.toLocaleString('id-ID') }}
                    rating
                </p>
            </div>
        </div>
    </div>
</template>
