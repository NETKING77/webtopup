<script setup lang="ts">
import { Button } from '@/components/ui/button';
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
    <div class="rounded-xl border border-border/50 bg-card/60 p-4 shadow-xl">
        <div class="flex items-start gap-3">
            <div
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/15"
            >
                <Headphones class="size-5 text-primary" />
            </div>
            <div class="flex-1">
                <h3 class="mb-1 text-sm font-semibold text-foreground">
                    Butuh Bantuan?
                </h3>
                <p class="mb-3 text-xs text-muted-foreground">
                    Kamu bisa hubungi admin disini.
                </p>
                <Button variant="outline" size="sm" class="w-full" as-child>
                    <a :href="csLink" target="_blank" rel="noopener noreferrer">
                        <Headphones class="mr-2 size-4 text-primary" />
                        Hubungi CS
                    </a>
                </Button>
            </div>
        </div>
    </div>
</template>
