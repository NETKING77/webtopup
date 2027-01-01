<script setup lang="ts">
import { PPOBBrandDataItem } from '@/types/cms/ppob';

defineProps<{
    brand: PPOBBrandDataItem;
}>();
</script>

<template>
    <div
        class="relative h-64 overflow-hidden border-b border-border/40 bg-secondary"
    >
        <img
            v-if="brand.banner"
            :src="brand.banner"
            :alt="brand.name"
            class="h-full w-full object-cover"
            loading="eager"
            fetchpriority="high"
            decoding="sync"
        />
        <div
            v-else
            aria-hidden="true"
            class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,hsl(24.58_94.98%_53.14%/0.22),transparent_70%)]"
        />
        <div
            class="absolute inset-0 bg-gradient-to-t from-background via-background/60 to-transparent"
        />

        <!-- Brand Info Overlay -->
        <div class="absolute right-0 bottom-0 left-0 p-5 sm:p-6">
            <div class="mx-auto max-w-7xl">
                <div class="flex items-end gap-4">
                    <!-- Brand Logo -->
                    <div
                        class="size-20 shrink-0 overflow-hidden rounded-xl border-2 border-primary/40 bg-card shadow-lg ring-2 ring-background sm:size-24"
                    >
                        <img
                            v-if="brand.image"
                            :src="brand.image"
                            :alt="brand.name"
                            width="96"
                            height="96"
                            class="h-full w-full object-cover"
                            loading="eager"
                            :fetchpriority="!brand.banner ? 'high' : undefined"
                            :decoding="!brand.banner ? 'sync' : 'async'"
                        />
                    </div>

                    <!-- Brand Name & Features -->
                    <div class="min-w-0 flex-1">
                        <h1
                            class="mb-2 truncate text-xl font-bold tracking-wide text-foreground uppercase sm:text-2xl"
                        >
                            {{ brand.name }}
                        </h1>
                        <div class="flex flex-wrap gap-2">
                            <div
                                class="flex items-center gap-1.5 rounded-lg border border-border/60 bg-secondary/90 px-3 py-1 text-xs font-medium text-foreground backdrop-blur-sm"
                            >
                                <svg
                                    aria-hidden="true"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="size-3.5 text-primary"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <circle cx="12" cy="12" r="10" />
                                    <polyline points="12 6 12 12 16 14" />
                                </svg>
                                Proses Cepat
                            </div>
                            <div
                                class="flex items-center gap-1.5 rounded-lg border border-border/60 bg-secondary/90 px-3 py-1 text-xs font-medium text-foreground backdrop-blur-sm"
                            >
                                <svg
                                    aria-hidden="true"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="size-3.5 text-primary"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"
                                    />
                                </svg>
                                Layanan Chat 24/7
                            </div>
                            <div
                                class="flex items-center gap-1.5 rounded-lg border border-border/60 bg-secondary/90 px-3 py-1 text-xs font-medium text-foreground backdrop-blur-sm"
                            >
                                <svg
                                    aria-hidden="true"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="size-3.5 text-primary"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                    />
                                </svg>
                                Pembayaran Aman
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
