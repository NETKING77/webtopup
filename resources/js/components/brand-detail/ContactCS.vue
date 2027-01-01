<script setup lang="ts">
import helpHeadsetIcon from '@/assets/icons/help-headset.svg';
import { useLocale } from '@/composables/useLocale';
import { sanitizeUrl } from '@/lib/sanitize';
import { usePage } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

const page = usePage();
const { t } = useLocale();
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
        class="group flex w-full items-center gap-3.5 rounded-xl border border-border/40 bg-storefront-card/50 p-4 text-card-foreground shadow-2xl transition-all duration-200 hover:border-primary/60 hover:bg-storefront-card/70 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
    >
        <img
            :src="helpHeadsetIcon"
            alt=""
            aria-hidden="true"
            width="36"
            height="36"
            decoding="async"
            class="size-9 shrink-0 object-contain transition-transform duration-200 group-hover:scale-105"
        />
        <div class="flex min-w-0 flex-1 flex-col items-start justify-center">
            <div class="text-sm font-bold text-foreground">
                {{ t('brand.needHelp') }}
            </div>
            <div class="text-xs font-medium text-muted-foreground">
                {{ t('brand.contactAdmin') }}
            </div>
        </div>
        <ChevronRight
            aria-hidden="true"
            class="size-4 shrink-0 text-muted-foreground transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-primary"
        />
    </a>
</template>
