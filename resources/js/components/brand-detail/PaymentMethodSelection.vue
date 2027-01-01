<script setup lang="ts">
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { Check, ChevronDown } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface ManualBank {
    id?: string;
    name?: string;
    account_number?: string;
    account_name?: string;
    img?: string;
}

interface PaymentMethod {
    id: string;
    name: string;
    fee: number;
    action: 'add' | 'multiply';
    img: string;
}

const props = withDefaults(
    defineProps<{
        paymentType: 'manual' | 'automatic';
        selectedPayment: string | null;
        manualBank: ManualBank;
        paymentMethods: PaymentMethod[];
        basePrice?: number | null;
        stepNumber?: number;
    }>(),
    {
        basePrice: null,
        stepNumber: 3,
    },
);

const emit = defineEmits<{
    'update:paymentType': [value: 'manual' | 'automatic'];
    'update:selectedPayment': [value: string | null];
}>();

const { t } = useLocale();
const { formatPrice } = useCurrency();

const hasManualBank = computed(() =>
    Boolean(props.manualBank?.id || props.manualBank?.name),
);

const qrisMethod = computed(
    () => props.paymentMethods.find((m) => m.id === 'qris') ?? null,
);

const virtualAccountMethods = computed(() =>
    props.paymentMethods.filter((m) => m.id !== 'qris'),
);

const isVaSelected = computed(
    () =>
        props.paymentType === 'automatic' &&
        virtualAccountMethods.value.some((m) => m.id === props.selectedPayment),
);

const isVaOpen = ref(false);

watch(
    isVaSelected,
    (selected) => {
        if (selected) {
            isVaOpen.value = true;
        }
    },
    { immediate: true },
);

const hasPrice = computed(
    () => props.basePrice !== null && props.basePrice > 0,
);

const calculateAutomaticTotal = (method: PaymentMethod): number | null => {
    if (!hasPrice.value || props.basePrice === null) {
        return null;
    }

    if (method.action === 'multiply') {
        return props.basePrice + props.basePrice * method.fee;
    }

    return props.basePrice + method.fee;
};

const selectManualPayment = () => {
    const manualId = props.manualBank.id ?? props.manualBank.name ?? null;
    emit('update:paymentType', 'manual');
    emit('update:selectedPayment', manualId);
};

const selectAutomaticPayment = (methodId: string) => {
    emit('update:paymentType', 'automatic');
    emit('update:selectedPayment', methodId);
};
</script>

<template>
    <section
        id="step-payment"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 shadow-2xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                {{ stepNumber }}
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                {{ t('brand.stepPayment') }}
            </h2>
        </div>

        <div class="space-y-3 p-4">
            <!-- Featured Direct Channel: QRIS Otomatis -->
            <button
                v-if="qrisMethod"
                type="button"
                :aria-pressed="
                    paymentType === 'automatic' &&
                    selectedPayment === qrisMethod.id
                "
                class="relative flex w-full cursor-pointer items-center justify-between gap-3 overflow-hidden rounded-xl bg-payment-category px-3.5 py-3 text-left text-payment-category-foreground transition-all duration-200 sm:px-4 sm:py-3.5"
                :class="
                    paymentType === 'automatic' &&
                    selectedPayment === qrisMethod.id
                        ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                        : 'border border-border/50 hover:ring-2 hover:ring-primary/70'
                "
                @click="selectAutomaticPayment(qrisMethod.id)"
            >
                <span
                    v-if="
                        paymentType === 'automatic' &&
                        selectedPayment === qrisMethod.id
                    "
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 bg-primary/10"
                />

                <div class="relative z-[1] flex min-w-0 items-center gap-3">
                    <div
                        class="flex h-9 w-16 shrink-0 items-center justify-center rounded-lg bg-white px-2 py-1 shadow-xs"
                    >
                        <img
                            :src="qrisMethod.img"
                            :alt="qrisMethod.name"
                            class="max-h-full max-w-full object-contain"
                            loading="lazy"
                        />
                    </div>
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-semibold text-payment-category-foreground sm:text-sm"
                        >
                            {{ qrisMethod.name }} ({{ t('brand.allPayment') }})
                        </div>
                        <div
                            class="truncate text-[11px] text-muted-foreground dark:text-zinc-300"
                        >
                            {{ t('brand.autoConfirm24h') }}
                        </div>
                    </div>
                </div>

                <div
                    class="relative z-[1] flex shrink-0 flex-col items-end text-right"
                >
                    <span
                        v-if="calculateAutomaticTotal(qrisMethod) !== null"
                        class="text-xs font-bold text-payment-category-foreground sm:text-sm"
                    >
                        {{ formatPrice(calculateAutomaticTotal(qrisMethod)) }}
                    </span>
                    <span v-else class="text-xs font-semibold text-primary">
                        +{{ (qrisMethod.fee * 100).toFixed(1) }}%
                    </span>
                    <span
                        class="text-[10px] text-muted-foreground dark:text-zinc-300"
                    >
                        {{ t('brand.auto') }}
                    </span>
                </div>

                <span
                    v-if="
                        paymentType === 'automatic' &&
                        selectedPayment === qrisMethod.id
                    "
                    aria-hidden="true"
                    class="absolute top-0 right-0 z-10 flex size-5 items-center justify-center rounded-bl-lg bg-primary text-primary-foreground"
                >
                    <Check class="size-3 stroke-[3]" />
                </span>
            </button>

            <!-- Featured Direct Channel: Transfer Manual (BEST PRICE / Rp 0 Fee) -->
            <button
                v-if="hasManualBank"
                type="button"
                :aria-pressed="
                    paymentType === 'manual' &&
                    selectedPayment === (manualBank.id ?? manualBank.name)
                "
                class="relative flex w-full cursor-pointer items-center justify-between gap-3 overflow-hidden rounded-xl bg-payment-category px-3.5 py-3 text-left text-payment-category-foreground transition-all duration-200 sm:px-4 sm:py-3.5"
                :class="
                    paymentType === 'manual' &&
                    selectedPayment === (manualBank.id ?? manualBank.name)
                        ? 'ring-2 ring-primary ring-offset-2 ring-offset-background'
                        : 'border border-border/50 hover:ring-2 hover:ring-primary/70'
                "
                @click="selectManualPayment"
            >
                <span
                    v-if="
                        paymentType === 'manual' &&
                        selectedPayment === (manualBank.id ?? manualBank.name)
                    "
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 bg-primary/10"
                />

                <!-- Diagonal BEST PRICE Corner Ribbon -->
                <span
                    aria-hidden="true"
                    class="pointer-events-none absolute top-[11px] -right-[26px] z-10 rotate-45 bg-primary px-7 py-0.5 text-[8px] font-bold tracking-wider text-primary-foreground uppercase shadow-xs"
                >
                    BEST PRICE
                </span>

                <div
                    class="relative z-[1] flex min-w-0 items-center gap-3 pr-2"
                >
                    <div
                        class="flex h-9 w-16 shrink-0 items-center justify-center rounded-lg bg-white px-2 py-1 shadow-xs"
                    >
                        <img
                            v-if="manualBank.img"
                            :src="manualBank.img"
                            :alt="manualBank.name || t('brand.manualTransfer')"
                            class="max-h-full max-w-full object-contain"
                            loading="lazy"
                        />
                        <span
                            v-else
                            class="text-[10px] font-bold text-zinc-800"
                        >
                            MANUAL
                        </span>
                    </div>
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-semibold text-payment-category-foreground sm:text-sm"
                        >
                            {{ manualBank.name }} ({{
                                t('brand.manualTransfer')
                            }})
                        </div>
                        <div
                            class="truncate text-[11px] text-muted-foreground dark:text-zinc-300"
                        >
                            {{
                                manualBank.account_number
                                    ? `${manualBank.account_number} - `
                                    : ''
                            }}{{
                                manualBank.account_name ||
                                t('brand.adminVerification')
                            }}
                        </div>
                    </div>
                </div>

                <div
                    class="relative z-[1] flex shrink-0 flex-col items-end pr-5 text-right"
                >
                    <span
                        v-if="hasPrice && basePrice !== null"
                        class="text-xs font-bold text-payment-category-foreground sm:text-sm"
                    >
                        {{ formatPrice(basePrice) }}
                    </span>
                    <span
                        v-else
                        class="rounded bg-success/15 px-1.5 py-0.5 text-[11px] font-semibold text-success"
                    >
                        {{ t('brand.freeFee') }}
                    </span>
                    <span class="text-[10px] text-success">
                        {{ t('brand.noAdminFee') }}
                    </span>
                </div>
            </button>

            <!-- Collapsible Two-Tier Accordion: Virtual Account -->
            <div
                v-if="virtualAccountMethods.length > 0"
                class="overflow-hidden rounded-xl border border-border/50 bg-payment-category text-payment-category-foreground"
            >
                <button
                    type="button"
                    :aria-expanded="isVaOpen"
                    class="flex w-full cursor-pointer items-center justify-between gap-2 bg-payment-category-header px-4 py-3 text-left transition-colors hover:brightness-110 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                    @click="isVaOpen = !isVaOpen"
                >
                    <div class="flex items-center gap-2">
                        <span
                            class="text-xs font-semibold tracking-wide text-foreground sm:text-sm"
                        >
                            Virtual Account
                        </span>
                        <span
                            v-if="isVaSelected"
                            class="rounded-full bg-primary/20 px-2 py-0.5 text-[10px] font-semibold text-primary"
                        >
                            {{ t('brand.selected') }}
                        </span>
                    </div>
                    <ChevronDown
                        aria-hidden="true"
                        class="size-4 shrink-0 text-muted-foreground transition-transform duration-200"
                        :class="{ 'rotate-180 text-primary': isVaOpen }"
                    />
                </button>

                <!-- Expanded 2-Column Payment Tile Grid -->
                <div
                    v-if="isVaOpen"
                    class="grid grid-cols-2 gap-2.5 border-t border-border/40 p-3 sm:gap-3"
                >
                    <button
                        v-for="method in virtualAccountMethods"
                        :key="method.id"
                        type="button"
                        :aria-pressed="
                            paymentType === 'automatic' &&
                            selectedPayment === method.id
                        "
                        class="relative flex cursor-pointer flex-col justify-between gap-2.5 overflow-hidden rounded-xl bg-payment-card p-3 text-left text-payment-card-foreground transition-all duration-200 sm:p-3.5"
                        :class="
                            paymentType === 'automatic' &&
                            selectedPayment === method.id
                                ? 'shadow-sm ring-2 ring-primary ring-offset-2 ring-offset-payment-category'
                                : 'border border-border/40 hover:ring-2 hover:ring-primary/70'
                        "
                        @click="selectAutomaticPayment(method.id)"
                    >
                        <span
                            v-if="
                                paymentType === 'automatic' &&
                                selectedPayment === method.id
                            "
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-0 bg-primary/12"
                        />

                        <span
                            v-if="
                                paymentType === 'automatic' &&
                                selectedPayment === method.id
                            "
                            aria-hidden="true"
                            class="absolute top-0 right-0 z-10 flex size-5 items-center justify-center rounded-bl-lg bg-primary text-primary-foreground"
                        >
                            <Check class="size-3 stroke-[3]" />
                        </span>

                        <div
                            class="relative z-[1] flex flex-wrap items-center justify-between gap-1.5"
                        >
                            <div
                                class="flex h-7 w-14 shrink-0 items-center justify-center rounded-md bg-white px-1.5 py-1 shadow-xs sm:h-8 sm:w-16"
                            >
                                <img
                                    :src="method.img"
                                    :alt="method.name"
                                    class="max-h-full max-w-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <span
                                v-if="calculateAutomaticTotal(method) !== null"
                                class="pr-3 text-[11px] font-bold text-payment-card-foreground sm:text-xs"
                            >
                                {{
                                    formatPrice(calculateAutomaticTotal(method))
                                }}
                            </span>
                            <span
                                v-else
                                class="pr-3 text-[11px] font-semibold text-primary"
                            >
                                {{
                                    formatPrice(method.fee, { showPlus: true })
                                }}
                            </span>
                        </div>

                        <div
                            class="relative z-[1] border-t border-border/40 pt-2"
                        >
                            <div
                                class="truncate text-[11px] font-semibold text-payment-card-foreground sm:text-xs"
                            >
                                {{ method.name }}
                            </div>
                            <div
                                class="mt-0.5 text-[10px] text-muted-foreground dark:text-zinc-300"
                            >
                                {{ t('brand.autoChecked') }}
                            </div>
                        </div>
                    </button>
                </div>

                <!-- Collapsed Preview Logo Strip / Footer Bar -->
                <button
                    v-if="!isVaOpen"
                    type="button"
                    :aria-label="t('brand.openVaAria')"
                    class="flex w-full cursor-pointer items-center justify-end gap-1.5 border-t border-border/40 bg-payment-category-footer px-3.5 py-2.5 transition-colors hover:brightness-105"
                    @click="isVaOpen = true"
                >
                    <span
                        v-for="method in virtualAccountMethods"
                        :key="`chip-${method.id}`"
                        class="flex h-6 w-11 items-center justify-center rounded bg-white px-1.5 py-0.5 shadow-xs"
                    >
                        <img
                            :src="method.img"
                            :alt="method.name"
                            class="max-h-full max-w-full object-contain"
                            loading="lazy"
                        />
                    </span>
                </button>
                <div
                    v-else
                    class="flex items-center justify-between border-t border-border/40 bg-payment-category-footer px-4 py-2 text-[11px] text-muted-foreground dark:text-zinc-300"
                >
                    <span>{{ t('brand.autoPayment24h') }}</span>
                </div>
            </div>
        </div>
    </section>
</template>
