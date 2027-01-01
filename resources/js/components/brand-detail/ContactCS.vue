<script setup lang="ts">
import { sanitizeUrl } from '@/lib/sanitize';
import { usePage } from '@inertiajs/vue3';
import { Headphones } from 'lucide-vue-next';

const page = usePage();
const csLink = sanitizeUrl(
    page.props.setting?.cs,
    'https://wa.me/6285642352531',
);
</script>

<template>
    <a
        :href="csLink"
        target="_blank"
        rel="noopener noreferrer"
        class="group flex w-full items-center justify-start gap-4 rounded-xl border border-border/40 bg-storefront-card/50 p-4 text-card-foreground shadow-2xl transition-all duration-200 hover:border-primary/60 hover:bg-storefront-card/70 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
    >
        <div
            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/15 text-primary transition-transform duration-200 group-hover:scale-105"
        >
            <Headphones aria-hidden="true" class="size-5" />
        </div>
        <div class="flex min-w-0 flex-col items-start justify-center">
            <div class="text-sm font-bold text-foreground">Butuh Bantuan?</div>
            <div class="text-xs font-medium text-muted-foreground">
                Kamu bisa hubungi admin disini.
            </div>
        </div>
    </a>
</template>
