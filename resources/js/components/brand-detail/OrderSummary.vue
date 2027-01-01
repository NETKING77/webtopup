<script setup lang="ts">
import { checkVoucher as checkVoucherRoute } from '@/actions/App/Http/Controllers/Main/TransactionController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { PPOBProductDataItem } from '@/types/cms/ppob';
import axios from 'axios';
import {
    ChevronUp,
    Loader2,
    ShoppingBag,
    TicketPercent,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ContactCS from './ContactCS.vue';
import ReviewRating from './ReviewRating.vue';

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
        brandName: string;
        brandImage?: string;
        selectedProduct: PPOBProductDataItem | null;
        selectedPayment: string | null;
        paymentType: 'manual' | 'automatic';
        totalAmount: number;
        discountAmount?: number;
        appliedVoucherCode?: string | null;
        manualBank: ManualBank;
        paymentMethods: PaymentMethod[];
        isLoading?: boolean;
        showInfoCards?: boolean;
        showVoucher?: boolean;
        mode?: 'desktop' | 'mobile-bar';
    }>(),
    {
        brandImage: undefined,
        discountAmount: 0,
        appliedVoucherCode: null,
        isLoading: false,
        showInfoCards: false,
        showVoucher: false,
        mode: 'desktop',
    },
);

const emit = defineEmits<{
    checkout: [];
    'voucher-applied': [code: string, discount: number];
    'voucher-removed': [];
}>();

const voucherCode = ref('');
const voucherError = ref<string | null>(null);
const localDiscountAmount = ref(0);
const isCheckingVoucher = ref(false);
const localAppliedVoucherCode = ref<string | null>(null);
const isMobileExpanded = ref(false);
const { t } = useLocale();
const { isUsd, formatPrice, formatIdr } = useCurrency();

const effectiveDiscount = computed(() =>
    props.showVoucher ? localDiscountAmount.value : props.discountAmount,
);

const effectiveVoucherCode = computed(() =>
    props.showVoucher
        ? localAppliedVoucherCode.value
        : props.appliedVoucherCode,
);

const paymentName = computed(() => {
    if (!props.selectedPayment) return null;

    if (props.paymentType === 'manual') {
        return props.manualBank.name || t('brand.manualTransfer');
    }

    return (
        props.paymentMethods.find((p) => p.id === props.selectedPayment)
            ?.name ?? null
    );
});

const paymentFee = computed(() => {
    if (
        !props.selectedProduct ||
        !props.selectedPayment ||
        props.paymentType !== 'automatic'
    ) {
        return 0;
    }

    const priceAfterDiscount = Math.max(
        0,
        props.selectedProduct.sell_price - effectiveDiscount.value,
    );

    return Math.max(0, props.totalAmount - priceAfterDiscount);
});

const summaryThumbnail = computed(
    () => props.selectedProduct?.image || props.brandImage || null,
);

const checkVoucher = async () => {
    if (!voucherCode.value) return;

    if (!props.selectedProduct) {
        voucherError.value = t('brand.selectProductFirst');
        return;
    }

    isCheckingVoucher.value = true;
    voucherError.value = null;

    try {
        const response = await axios.post(checkVoucherRoute().url, {
            voucher_code: voucherCode.value,
            amount: props.selectedProduct.sell_price,
        });

        if (response.data.data.valid) {
            localDiscountAmount.value = response.data.data.discount_amount;
            localAppliedVoucherCode.value = response.data.data.voucher_code;
            emit(
                'voucher-applied',
                response.data.data.voucher_code,
                response.data.data.discount_amount,
            );
        }
    } catch (error: any) {
        voucherError.value =
            error.response?.data?.message || t('brand.invalidPromo');
        localDiscountAmount.value = 0;
        localAppliedVoucherCode.value = null;
        emit('voucher-removed');
    } finally {
        isCheckingVoucher.value = false;
    }
};

const removeVoucher = () => {
    voucherCode.value = '';
    localDiscountAmount.value = 0;
    localAppliedVoucherCode.value = null;
    voucherError.value = null;
    emit('voucher-removed');
};

watch(
    () => props.selectedProduct,
    (nextProduct) => {
        if (!nextProduct) {
            isMobileExpanded.value = false;
        }
        if (props.showVoucher && localAppliedVoucherCode.value) {
            removeVoucher();
        }
    },
);
</script>

<template>
    <!-- Mobile Sticky Bottom Checkout Bar + Expandable Summary Drawer -->
    <div
        v-if="mode === 'mobile-bar'"
        class="fixed inset-x-0 bottom-0 z-40 block w-full rounded-t-xl border-t border-border/60 bg-secondary/95 px-3.5 pt-3 pb-[max(0.875rem,env(safe-area-inset-bottom))] shadow-[0_-10px_30px_rgba(0,0,0,0.45)] backdrop-blur-md lg:hidden"
    >
        <!-- Empty State -->
        <div
            v-if="!selectedProduct"
            class="mb-2.5 flex h-12 items-center justify-center rounded-lg border border-dashed border-border/80 bg-background/40 px-3 text-center text-xs text-muted-foreground"
        >
            {{ t('brand.emptySummary') }}
        </div>

        <!-- Selected Product Expandable Summary -->
        <div v-else class="mb-2.5">
            <!-- Expanded Breakdown Drawer -->
            <div
                v-if="isMobileExpanded"
                class="mb-2.5 space-y-2 rounded-lg border border-border/60 bg-background/70 p-3 text-xs"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="text-muted-foreground">{{
                        t('brand.paymentMethod')
                    }}</span>
                    <span class="truncate font-semibold text-foreground">
                        {{ paymentName || t('brand.notSelected') }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-muted-foreground">{{
                        t('brand.price')
                    }}</span>
                    <span class="font-medium text-foreground">
                        {{ formatPrice(selectedProduct.sell_price) }}
                    </span>
                </div>

                <div
                    v-if="effectiveVoucherCode && effectiveDiscount > 0"
                    class="flex items-center justify-between gap-2 text-success"
                >
                    <span class="font-medium">{{ t('brand.discount') }}</span>
                    <span class="font-semibold">
                        {{ formatPrice(-effectiveDiscount) }}
                    </span>
                </div>

                <div
                    v-if="paymentFee > 0"
                    class="flex items-center justify-between gap-2"
                >
                    <span class="text-muted-foreground">{{
                        t('brand.fee')
                    }}</span>
                    <span class="font-medium text-foreground">
                        {{ formatPrice(paymentFee) }}
                    </span>
                </div>

                <div
                    class="space-y-1 border-t border-dashed border-border/70 pt-2"
                >
                    <div
                        class="flex items-center justify-between text-sm font-bold"
                    >
                        <span class="text-foreground">{{
                            t('brand.totalPayment')
                        }}</span>
                        <span class="text-primary">
                            {{ formatPrice(totalAmount) }}
                        </span>
                    </div>
                    <p
                        v-if="isUsd"
                        class="text-right text-[11px] font-medium text-muted-foreground"
                    >
                        {{
                            t('brand.actualChargeIdr', {
                                amount: formatIdr(totalAmount),
                            })
                        }}
                    </p>
                </div>
            </div>

            <!-- Compact Tappable Header Bar -->
            <button
                type="button"
                :aria-expanded="isMobileExpanded"
                class="flex w-full cursor-pointer items-center justify-between gap-2.5 rounded-lg border border-border/60 bg-background/50 px-3 py-2 text-left transition-colors hover:border-primary/60"
                @click="isMobileExpanded = !isMobileExpanded"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <img
                        v-if="summaryThumbnail"
                        :src="summaryThumbnail"
                        :alt="selectedProduct.name"
                        class="size-9 shrink-0 rounded-md bg-muted object-cover"
                    />
                    <div class="min-w-0">
                        <div
                            class="truncate text-xs font-semibold text-foreground"
                        >
                            {{ selectedProduct.name }}
                        </div>
                        <div class="truncate text-[11px] text-muted-foreground">
                            {{ paymentName || t('brand.tapForDetails') }}
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <div class="flex flex-col items-end">
                        <span class="text-sm font-bold text-primary">
                            {{ formatPrice(totalAmount) }}
                        </span>
                        <span
                            v-if="isUsd"
                            class="text-[10px] leading-tight text-muted-foreground"
                        >
                            {{ formatIdr(totalAmount) }}
                        </span>
                    </div>
                    <ChevronUp
                        aria-hidden="true"
                        class="size-4 text-muted-foreground transition-transform duration-200"
                        :class="{ 'rotate-180 text-primary': isMobileExpanded }"
                    />
                </div>
            </button>
        </div>

        <Button
            type="button"
            class="bg-button-gradient h-10 w-full gap-2 rounded-lg border-0 text-sm font-semibold text-primary-foreground shadow-md shadow-primary/25 transition-all hover:brightness-110"
            :disabled="isLoading"
            @click="emit('checkout')"
        >
            <Loader2 v-if="isLoading" class="size-4 animate-spin" />
            <ShoppingBag v-else class="size-4" />
            <span>{{
                isLoading ? t('brand.processing') : t('brand.orderNow')
            }}</span>
        </Button>
    </div>

    <!-- Desktop Sticky Sidebar Summary -->
    <div v-else class="space-y-4">
        <template v-if="showInfoCards">
            <ReviewRating :rating="4.99" :totalReviews="10521" />

            <ContactCS />
        </template>

        <!-- Optional Inline Voucher Section (when not rendered as Step 5) -->
        <div
            v-if="showVoucher"
            class="overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 shadow-2xl"
        >
            <div
                class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-primary-foreground"
                >
                    <TicketPercent aria-hidden="true" class="size-4" />
                </div>
                <h3
                    class="px-4 py-2 text-sm/6 font-semibold text-card-foreground"
                >
                    {{ t('brand.stepPromo') }}
                </h3>
            </div>

            <div class="p-4">
                <div class="flex flex-col gap-2 min-[340px]:flex-row">
                    <div class="relative w-full">
                        <div
                            aria-hidden="true"
                            class="absolute top-2.5 left-2.5 text-muted-foreground"
                        >
                            <TicketPercent class="size-4" />
                        </div>
                        <Input
                            v-model="voucherCode"
                            :aria-label="t('brand.promoAria')"
                            :placeholder="t('brand.promoPlaceholder')"
                            class="h-9 rounded-lg border-border bg-input pl-9 text-xs"
                            :disabled="!!localAppliedVoucherCode"
                            @keyup.enter="checkVoucher"
                        />
                    </div>
                    <Button
                        v-if="!localAppliedVoucherCode"
                        type="button"
                        class="bg-button-gradient h-9 border-0 text-xs font-semibold text-primary-foreground"
                        :disabled="isCheckingVoucher || !voucherCode"
                        @click="checkVoucher"
                    >
                        <Loader2
                            v-if="isCheckingVoucher"
                            aria-hidden="true"
                            class="size-4 animate-spin"
                        />
                        <span v-else>{{ t('brand.apply') }}</span>
                    </Button>
                    <Button
                        v-else
                        type="button"
                        variant="destructive"
                        class="h-9 text-xs font-semibold"
                        @click="removeVoucher"
                    >
                        {{ t('brand.remove') }}
                    </Button>
                </div>
                <div role="status" aria-live="polite">
                    <p
                        v-if="voucherError"
                        class="mt-2 text-xs text-destructive"
                    >
                        {{ voucherError }}
                    </p>
                    <p
                        v-if="localAppliedVoucherCode"
                        class="mt-2 text-xs text-success"
                    >
                        {{
                            t('brand.voucherAppliedShort', {
                                amount: formatPrice(localDiscountAmount),
                            })
                        }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Compact Bangjeff-Style Order Summary Box -->
        <div
            v-if="!selectedProduct"
            class="rounded-xl border border-dashed border-border/80 bg-secondary text-sm text-secondary-foreground"
        >
            <div
                class="flex h-[98px] items-center justify-center px-4 text-center text-muted-foreground"
            >
                {{ t('brand.emptySummary') }}
            </div>
        </div>

        <div
            v-else
            class="space-y-3 rounded-xl border border-border/50 bg-secondary/90 p-4 text-sm shadow-xl"
        >
            <div class="flex items-center gap-3 border-b border-border/50 pb-3">
                <img
                    v-if="summaryThumbnail"
                    :src="summaryThumbnail"
                    :alt="selectedProduct.name"
                    class="size-12 shrink-0 rounded-lg bg-muted object-cover ring-1 ring-border/50"
                />
                <div class="min-w-0 flex-1">
                    <div
                        class="truncate text-xs font-medium text-muted-foreground"
                    >
                        {{ brandName }}
                    </div>
                    <div
                        class="line-clamp-2 text-sm font-semibold text-foreground"
                    >
                        {{ selectedProduct.name }}
                    </div>
                </div>
            </div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between gap-3">
                    <span class="text-muted-foreground">{{
                        t('brand.price')
                    }}</span>
                    <span class="font-medium text-foreground">
                        {{ formatPrice(selectedProduct.sell_price) }}
                    </span>
                </div>

                <div
                    v-if="effectiveVoucherCode && effectiveDiscount > 0"
                    class="flex justify-between gap-3 text-success"
                >
                    <span class="font-medium">{{ t('brand.discount') }}</span>
                    <span class="font-semibold">
                        {{ formatPrice(-effectiveDiscount) }}
                    </span>
                </div>

                <div v-if="paymentName" class="flex justify-between gap-3">
                    <span class="text-muted-foreground">{{
                        t('brand.paymentMethod')
                    }}</span>
                    <span class="text-right font-medium text-foreground">
                        {{ paymentName }}
                    </span>
                </div>

                <div v-if="paymentFee > 0" class="flex justify-between gap-3">
                    <span class="text-muted-foreground">{{
                        t('brand.fee')
                    }}</span>
                    <span class="font-medium text-foreground">
                        {{ formatPrice(paymentFee) }}
                    </span>
                </div>

                <div
                    class="space-y-1 border-t border-dashed border-border/70 pt-2.5"
                >
                    <div class="flex justify-between text-base font-bold">
                        <span class="text-foreground">{{
                            t('brand.totalPayment')
                        }}</span>
                        <span class="text-primary">
                            {{ formatPrice(totalAmount) }}
                        </span>
                    </div>
                    <p
                        v-if="isUsd"
                        class="text-right text-[11px] font-medium text-muted-foreground"
                    >
                        {{
                            t('brand.actualChargeIdr', {
                                amount: formatIdr(totalAmount),
                            })
                        }}
                    </p>
                </div>
            </div>
        </div>

        <Button
            type="button"
            class="bg-button-gradient h-10 w-full gap-2 rounded-lg border-0 text-sm font-semibold text-primary-foreground shadow-md shadow-primary/25 transition-all hover:brightness-110"
            :disabled="isLoading"
            @click="emit('checkout')"
        >
            <Loader2 v-if="isLoading" class="size-4 animate-spin" />
            <ShoppingBag v-else class="size-4" />
            <span>{{
                isLoading ? t('brand.processing') : t('brand.orderNow')
            }}</span>
        </Button>
    </div>
</template>
