<script setup lang="ts">
import { sanitizeHtml } from '@/lib/sanitize';
import { formatCurrency } from '@/lib/utils';
import { PPOBProductDataItem } from '@/types/cms/ppob';
import { Check, ClockIcon, Zap } from 'lucide-vue-next';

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
        id="step-nominal"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/50 bg-card/60 shadow-xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/50 bg-card"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                2
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                Pilih Nominal
            </h2>
        </div>

        <div class="p-3.5 sm:p-5">
            <div
                v-if="products && products.length > 0"
                role="radiogroup"
                aria-label="Daftar nominal produk"
                class="grid grid-cols-1 gap-2.5 min-[340px]:grid-cols-2 sm:grid-cols-3 sm:gap-3"
            >
                <button
                    v-for="product in products"
                    :key="product.id"
                    type="button"
                    role="radio"
                    :aria-checked="selectedProduct === product.id"
                    class="group/variant relative flex min-h-[92px] cursor-pointer overflow-hidden rounded-xl bg-order-variant text-left text-order-variant-foreground shadow-sm transition-all duration-300 outline-none"
                    :class="
                        selectedProduct === product.id
                            ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                            : 'border border-border/50 hover:ring-2 hover:ring-primary hover:ring-offset-2 hover:ring-offset-background'
                    "
                    @click="emit('update:selectedProduct', product.id)"
                >
                    <!-- Selected Check Ribbon -->
                    <span
                        v-if="selectedProduct === product.id"
                        aria-hidden="true"
                        class="absolute top-0 right-0 z-10 flex size-6 items-center justify-center rounded-bl-lg bg-primary text-primary-foreground"
                    >
                        <Check class="size-3.5 stroke-[3]" />
                    </span>

                    <span
                        class="relative flex w-full flex-col justify-between divide-y divide-border/40"
                    >
                        <!-- Variant Top Body -->
                        <div
                            class="flex flex-col justify-start gap-1.5 p-2.5 sm:p-3"
                        >
                            <span
                                class="block pr-5 text-xs leading-snug font-semibold break-words text-order-variant-foreground"
                            >
                                {{ product.name }}
                            </span>
                            <div
                                class="flex w-full items-center gap-1.5 sm:gap-2 md:gap-2.5"
                            >
                                <div
                                    v-if="product.image"
                                    class="flex aspect-square w-6 shrink-0 items-center md:w-8"
                                >
                                    <img
                                        :src="product.image"
                                        :alt="product.name"
                                        width="32"
                                        height="32"
                                        decoding="async"
                                        class="size-full object-contain transition-transform duration-300 group-hover/variant:scale-110 group-hover/variant:rotate-12"
                                        loading="lazy"
                                    />
                                </div>
                                <span
                                    class="flex min-w-0 items-center text-[13px] font-semibold break-words text-primary min-[380px]:text-[14px] md:text-[16px]"
                                >
                                    {{ formatCurrency(product.sell_price) }}
                                </span>
                            </div>
                        </div>

                        <!-- Variant Bottom Strip -->
                        <div
                            class="flex w-full items-center justify-between gap-2 rounded-b-xl bg-gradient-to-b from-muted to-muted/40 px-2.5 py-1.5"
                        >
                            <span
                                v-if="product.description"
                                v-html="sanitizeHtml(product.description)"
                                class="line-clamp-1 text-[10px] text-muted-foreground"
                            />
                            <span v-else />

                            <span
                                v-if="product.delay"
                                class="inline-flex shrink-0 items-center gap-1 rounded bg-warning/15 px-1.5 py-0.5 text-[10px] font-semibold text-warning"
                            >
                                <ClockIcon class="size-3" />
                                <span>Delay</span>
                            </span>
                            <span
                                v-else
                                class="inline-flex shrink-0 items-center gap-1 rounded bg-white px-1.5 py-0.5 text-[10px] font-bold tracking-tight text-[#285346]"
                            >
                                <Zap
                                    aria-hidden="true"
                                    class="size-3 fill-[#285346] text-[#285346]"
                                />
                                <span>INSTAN</span>
                            </span>
                        </div>
                    </span>
                </button>
            </div>
            <div v-else class="py-8 text-center text-sm text-muted-foreground">
                Tidak ada produk tersedia
            </div>
        </div>
    </section>
</template>
