<script setup lang="ts">
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { sanitizeHtml } from '@/lib/sanitize';
import { PPOBProductDataItem } from '@/types/cms/ppob';
import { Check, ClockIcon, Zap } from 'lucide-vue-next';

defineProps<{
    products: PPOBProductDataItem[];
    selectedProduct: number | null;
}>();

const emit = defineEmits<{
    'update:selectedProduct': [value: number];
}>();

const { t } = useLocale();
const { formatPrice } = useCurrency();
</script>

<template>
    <section
        id="step-nominal"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 shadow-2xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                2
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                {{ t('brand.stepNominal') }}
            </h2>
        </div>

        <div class="p-3.5 sm:p-4">
            <div
                v-if="products && products.length > 0"
                role="radiogroup"
                :aria-label="t('brand.nominalListAria')"
                class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-2 lg:grid-cols-3"
            >
                <button
                    v-for="product in products"
                    :key="product.id"
                    type="button"
                    role="radio"
                    :aria-checked="selectedProduct === product.id"
                    class="bg-pattern-dots group/variant relative flex min-h-[88px] cursor-pointer overflow-hidden rounded-xl bg-order-variant text-left text-order-variant-foreground shadow-sm transition-all duration-200 outline-none"
                    :class="
                        selectedProduct === product.id
                            ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                            : 'border border-border/50 hover:ring-2 hover:ring-primary/80 hover:ring-offset-2 hover:ring-offset-background'
                    "
                    @click="emit('update:selectedProduct', product.id)"
                >
                    <!-- Selected Warm Tint Overlay -->
                    <span
                        v-if="selectedProduct === product.id"
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 bg-primary/12"
                    />

                    <!-- Selected Check Ribbon -->
                    <span
                        v-if="selectedProduct === product.id"
                        aria-hidden="true"
                        class="absolute top-0 right-0 z-10 flex size-6 items-center justify-center rounded-bl-lg bg-primary text-primary-foreground"
                    >
                        <Check class="size-3.5 stroke-[3]" />
                    </span>

                    <span
                        class="relative z-[1] flex w-full flex-col justify-between divide-y divide-border/40"
                    >
                        <!-- Variant Top Body -->
                        <div
                            class="flex flex-col justify-start gap-1.5 p-2.5 sm:p-3"
                        >
                            <span
                                class="block pr-5 text-[11px] leading-snug font-semibold break-words text-order-variant-foreground min-[380px]:text-xs"
                            >
                                {{ product.name }}
                            </span>
                            <div
                                class="flex w-full items-center gap-1.5 sm:gap-2"
                            >
                                <div
                                    v-if="product.image"
                                    class="flex aspect-square w-6 shrink-0 items-center md:w-7"
                                >
                                    <img
                                        :src="product.image"
                                        :alt="product.name"
                                        width="28"
                                        height="28"
                                        decoding="async"
                                        class="size-full object-contain transition-transform duration-300 group-hover/variant:scale-110 group-hover/variant:rotate-12"
                                        loading="lazy"
                                    />
                                </div>
                                <span
                                    class="flex min-w-0 items-center text-xs font-bold break-words text-primary min-[380px]:text-[13px] md:text-[15px]"
                                >
                                    {{ formatPrice(product.sell_price) }}
                                </span>
                            </div>
                        </div>

                        <!-- Variant Bottom Strip -->
                        <div
                            class="flex w-full items-center justify-between gap-1.5 rounded-b-xl bg-gradient-to-b from-muted/85 to-muted/40 px-2.5 py-1.5"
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
                                <span>{{ t('brand.delay') }}</span>
                            </span>
                            <span
                                v-else
                                class="inline-flex shrink-0 items-center gap-1 rounded bg-white px-1.5 py-0.5 text-[9px] font-bold tracking-tight text-[#285346] min-[380px]:text-[10px]"
                            >
                                <Zap
                                    aria-hidden="true"
                                    class="size-2.5 fill-[#285346] text-[#285346] min-[380px]:size-3"
                                />
                                <span>{{ t('brand.instant') }}</span>
                            </span>
                        </div>
                    </span>
                </button>
            </div>
            <div v-else class="py-8 text-center text-sm text-muted-foreground">
                {{ t('brand.noProducts') }}
            </div>
        </div>
    </section>
</template>
