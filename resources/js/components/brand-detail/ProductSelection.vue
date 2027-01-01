<script setup lang="ts">
import { sanitizeHtml } from '@/lib/sanitize';
import { formatCurrency } from '@/lib/utils';
import { PPOBProductDataItem } from '@/types/cms/ppob';
import { ClockIcon } from 'lucide-vue-next';

defineProps<{
    products: PPOBProductDataItem[];
    selectedProduct: number | null;
}>();

const emit = defineEmits<{
    'update:selectedProduct': [value: number];
}>();
</script>

<template>
    <section
        class="overflow-hidden rounded-xl border border-border/60 bg-card shadow-sm"
    >
        <div
            class="flex items-center gap-3 border-b border-border/60 bg-payment-category-header px-5 py-3.5"
        >
            <span
                class="bg-button-gradient flex size-7 shrink-0 items-center justify-center rounded-lg text-sm font-bold text-primary-foreground shadow-sm"
                >2</span
            >
            <h2 class="text-base font-bold tracking-wide text-foreground">
                Pilih Produk
            </h2>
        </div>

        <div class="p-5 sm:p-6">
            <div
                v-if="products && products.length > 0"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
            >
                <button
                    v-for="product in products"
                    :key="product.id"
                    type="button"
                    :aria-pressed="selectedProduct === product.id"
                    class="group flex h-full flex-col overflow-hidden rounded-xl border-2 bg-order-variant text-left text-order-variant-foreground transition-all duration-200 hover:-translate-y-0.5"
                    :class="
                        selectedProduct === product.id
                            ? 'border-primary shadow-md ring-2 shadow-primary/10 ring-primary/35'
                            : 'border-border/70 hover:border-primary/60'
                    "
                    @click="emit('update:selectedProduct', product.id)"
                >
                    <div
                        class="px-3.5 pt-3.5 text-sm leading-snug font-semibold text-foreground"
                    >
                        {{ product.name }}
                    </div>

                    <div
                        class="mt-2.5 flex flex-1 flex-col justify-between text-sm font-bold text-primary"
                    >
                        <div class="flex items-center gap-2 px-3.5 md:gap-2.5">
                            <div
                                v-if="product.image"
                                class="flex aspect-square size-6 shrink-0 items-center md:size-7"
                            >
                                <img
                                    :src="product.image"
                                    :alt="product.name"
                                    width="28"
                                    height="28"
                                    decoding="async"
                                    class="size-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <span
                                class="text-sm font-bold text-primary md:text-[15px]"
                            >
                                {{ formatCurrency(product.sell_price) }}
                            </span>
                        </div>

                        <div
                            class="mt-4 flex w-full flex-col gap-1.5 border-t border-border/50 bg-secondary/75 px-3.5 py-2.5 text-xs font-medium text-foreground"
                        >
                            <div
                                v-if="product.delay"
                                class="flex items-center gap-1.5 text-warning"
                            >
                                <ClockIcon class="size-3.5 shrink-0" />
                                <span>Delay</span>
                            </div>
                            <span
                                v-if="product.description"
                                v-html="sanitizeHtml(product.description)"
                                class="text-muted-foreground"
                            />
                            <span
                                v-else-if="!product.delay"
                                class="text-muted-foreground"
                            >
                                Proses Instan
                            </span>
                        </div>
                    </div>
                </button>
            </div>
            <div v-else class="py-8 text-center text-sm text-muted-foreground">
                Tidak ada produk tersedia
            </div>
        </div>
    </section>
</template>
