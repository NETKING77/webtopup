<script setup lang="ts">
import {
    checkVoucher as checkVoucherRoute,
    store,
} from '@/actions/App/Http/Controllers/Main/TransactionController';
import AccountDataForm from '@/components/brand-detail/AccountDataForm.vue';
import BrandBanner from '@/components/brand-detail/BrandBanner.vue';
import ContactCS from '@/components/brand-detail/ContactCS.vue';
import ContactDetailsForm from '@/components/brand-detail/ContactDetailsForm.vue';
import OrderSummary from '@/components/brand-detail/OrderSummary.vue';
import PaymentMethodSelection from '@/components/brand-detail/PaymentMethodSelection.vue';
import ProductSelection from '@/components/brand-detail/ProductSelection.vue';
import ReviewRating from '@/components/brand-detail/ReviewRating.vue';
import TurnstileWidget from '@/components/TurnstileWidget.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { useMainLayout } from '@/composables/useMainLayout';
import { useSwal } from '@/composables/useSwal';
import MainLayout from '@/layouts/MainLayout.vue';
import { sanitizeHtml } from '@/lib/sanitize';
import { PPOBBrandDataItem, PPOBProductDataItem } from '@/types/cms/ppob';
import { FaqDataItem } from '@/types/cms/web';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import axios from 'axios';
import { ChevronDown, FileText, Loader2, TicketPercent } from 'lucide-vue-next';
import {
    computed,
    defineAsyncComponent,
    onBeforeUnmount,
    ref,
    watch,
} from 'vue';

defineOptions({
    layout: MainLayout,
});

const Maintenance = defineAsyncComponent(
    () => import('@/pages/main/Maintenance.vue'),
);

const props = defineProps<{
    brand: PPOBBrandDataItem;
    faqs: FaqDataItem[];
}>();
const page = usePage();
const { t } = useLocale();
const { formatPrice } = useCurrency();
const user = page.props.auth.user;
const setting = page.props.setting;
const activeMobileTab = ref<'transaction' | 'details'>('transaction');

useMainLayout(() => ({
    hasMobileStickyBar:
        setting?.maintenance_status !== 'active' &&
        activeMobileTab.value === 'transaction',
}));

// Form data using Inertia's useForm
const form = useForm({
    type: props.brand.settings?.type || 'id',
    account_id: '', // 36688862
    server_id: '', // 2052
    product_id: null as number | null,
    voucher_code: null as string | null,
    email: user?.email || '',
    name: user?.name || '',
    phone: user?.phone || '',
    payment_type: 'manual' as 'manual' | 'automatic',
    payment_method: null as string | null,
    cf_turnstile_response: '',
});

const turnstileRef = ref<InstanceType<typeof TurnstileWidget> | null>(null);

const resolvedUsername = ref<string | null>(null);
const checkError = ref<string | null>(null);
const isLoadingCheck = ref(false);
const discountAmount = ref(0);
const voucherInput = ref('');
const voucherError = ref<string | null>(null);
const isCheckingVoucher = ref(false);
const isDescriptionExpanded = ref(false);

const abortController = ref<AbortController | null>(null);
let isUnmounted = false;

const checkGameAccount = useDebounceFn(async () => {
    if (isUnmounted) {
        return;
    }

    // Check if brand is mobile legends
    if (!props.brand.name.toLowerCase().includes('mobile legend')) {
        return;
    }

    if (!form.account_id) return;
    if (inputType.value === 'id+server' && !form.server_id) return;

    // Cancel previous request
    if (abortController.value) {
        abortController.value.abort();
    }
    const controller = new AbortController();
    abortController.value = controller;

    isLoadingCheck.value = true;
    resolvedUsername.value = null;
    checkError.value = null;

    try {
        const response = await axios.post(
            '/check-game-account',
            {
                account_id: form.account_id,
                server_id: form.server_id,
                slug: props.brand.slug,
            },
            {
                signal: controller.signal,
            },
        );

        if (isUnmounted || controller.signal.aborted) {
            return;
        }

        if (response.data.status || response.data.code === 200) {
            resolvedUsername.value =
                response.data.data?.username ||
                response.data.data?.data?.username;
        } else {
            checkError.value = response.data.message || t('brand.idNotFound');
        }
    } catch (error: any) {
        if (isUnmounted || controller.signal.aborted || axios.isCancel(error)) {
            return;
        }
        resolvedUsername.value = null;
        checkError.value =
            error.response?.data?.message || t('brand.checkIdFailed');
    } finally {
        if (!isUnmounted && !controller.signal.aborted) {
            isLoadingCheck.value = false;
        }
    }
}, 800);

onBeforeUnmount(() => {
    isUnmounted = true;
    abortController.value?.abort();
    abortController.value = null;
});

watch(
    () => [form.account_id, form.server_id],
    () => {
        checkGameAccount();
    },
);

// Computed
const inputType = computed(() => props.brand.settings?.type || 'id');
const labelId = computed(() => props.brand.settings?.label_id || 'ID');
const labelServer = computed(
    () => props.brand.settings?.label_server || 'Server',
);
const serverOptions = computed(() => props.brand.settings?.servers || []);

const selectedProductData = computed(() => {
    if (!form.product_id || !props.brand.products) return null;
    return props.brand.products.find((p) => p.id === form.product_id);
});

// Manual payment - Bank accounts
const manualBank = {
    id: setting?.manual_transfer_bank,
    name: setting?.manual_transfer_bank,
    account_number: setting?.manual_transfer_account_number,
    account_name: setting?.manual_transfer_account_name,
    img: setting?.manual_transfer_bank_logo,
};

// Automatic payment methods
const paymentMethods = [
    {
        id: 'qris',
        name: 'QRIS',
        fee: 0.007, // 0.7%
        action: 'multiply' as const,
        img: '/images/QRIS.svg',
    },
    {
        id: 'bca',
        name: 'Virtual Account BCA',
        fee: 4000, // Flat 4000 IDR
        action: 'add' as const,
        img: '/images/BCA.svg',
    },
    {
        id: 'mandiri',
        name: 'Virtual Account Mandiri',
        fee: 4000, // Flat 4000 IDR
        action: 'add' as const,
        img: '/images/MANDIRI.svg',
    },
    {
        id: 'bni',
        name: 'Virtual Account BNI',
        fee: 4000, // Flat 4000 IDR
        action: 'add' as const,
        img: '/images/BNI.svg',
    },
    {
        id: 'bri',
        name: 'Virtual Account BRI',
        fee: 4000, // Flat 4000 IDR
        action: 'add' as const,
        img: '/images/BRI.svg',
    },
    {
        id: 'permata',
        name: 'Virtual Account Permata',
        fee: 4000, // Flat 4000 IDR
        action: 'add' as const,
        img: '/images/PERMATA.svg',
    },
];

// Price after voucher discount (used to show live fee-inclusive totals per payment channel)
const priceAfterDiscount = computed(() => {
    if (!selectedProductData.value) return null;

    return Math.max(
        0,
        selectedProductData.value.sell_price - discountAmount.value,
    );
});

// Calculate total with fee
const totalAmount = computed(() => {
    if (priceAfterDiscount.value === null) return 0;

    // Manual payment has no fee
    if (form.payment_type === 'manual') {
        return priceAfterDiscount.value;
    }

    // Automatic payment - calculate fee
    if (!form.payment_method) return priceAfterDiscount.value;

    const method = paymentMethods.find((m) => m.id === form.payment_method);
    if (!method) return priceAfterDiscount.value;

    if (method.action === 'multiply') {
        // Multiply: price * fee, then add to base price
        const feeAmount = priceAfterDiscount.value * method.fee;
        return priceAfterDiscount.value + feeAmount;
    } else {
        // Add: flat fee
        return priceAfterDiscount.value + method.fee;
    }
});

const { toast } = useSwal();

const handleVoucherApplied = (code: string, discount: number) => {
    form.voucher_code = code;
    discountAmount.value = discount;
};

const handleVoucherRemoved = () => {
    voucherInput.value = '';
    voucherError.value = null;
    form.voucher_code = null;
    discountAmount.value = 0;
};

const checkVoucher = async () => {
    if (!voucherInput.value.trim()) return;

    if (!selectedProductData.value) {
        voucherError.value = t('brand.selectProductFirst');
        return;
    }

    isCheckingVoucher.value = true;
    voucherError.value = null;

    try {
        const response = await axios.post(checkVoucherRoute().url, {
            voucher_code: voucherInput.value.trim(),
            amount: selectedProductData.value.sell_price,
        });

        if (response.data.data.valid) {
            handleVoucherApplied(
                response.data.data.voucher_code,
                response.data.data.discount_amount,
            );
        }
    } catch (error: any) {
        voucherError.value =
            error.response?.data?.message || t('brand.invalidPromo');
        form.voucher_code = null;
        discountAmount.value = 0;
    } finally {
        isCheckingVoucher.value = false;
    }
};

watch(selectedProductData, () => {
    if (form.voucher_code) {
        handleVoucherRemoved();
    }
});

const hasLongDescription = computed(
    () => (props.brand.description?.length ?? 0) > 360,
);

const handleCheckout = () => {
    // Validation
    if (!form.account_id) {
        toast.fire({
            icon: 'error',
            title: t('brand.toastFillField', { field: labelId.value }),
        });
        return;
    }

    if (inputType.value === 'id+server' && !form.server_id) {
        toast.fire({
            icon: 'error',
            title: t('brand.toastFillField', { field: labelServer.value }),
        });
        return;
    }

    if (!form.product_id) {
        toast.fire({
            icon: 'error',
            title: t('brand.toastSelectProduct'),
        });
        return;
    }

    if (!form.name || !form.phone || !form.email) {
        toast.fire({
            icon: 'error',
            title: t('brand.toastFillContact'),
        });
        return;
    }

    if (!form.payment_method) {
        toast.fire({
            icon: 'error',
            title: t('brand.toastSelectPayment'),
        });
        return;
    }

    form.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            toast.fire({
                icon: 'success',
                title: t('brand.toastOrderCreated'),
            });
        },
        onError: (errors) => {
            turnstileRef.value?.reset();
            toast.fire({
                icon: 'error',
                title: errors.cf_turnstile_response
                    ? t('brand.toastTurnstileFailed')
                    : errors.account_id
                      ? t('brand.toastInvalidGameId')
                      : errors.error || t('brand.toastGenericError'),
            });
        },
    });
};
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head>
            <title>{{ `${brand.name} - ${t('brand.titleSuffix')}` }}</title>
            <component :is="'script'" type="application/ld+json">
                {{
                    JSON.stringify({
                        '@context': 'https://schema.org',
                        '@type': 'Product',
                        name: brand.name,
                        description: `Top up ${brand.name} termurah dan terpercaya di ${setting?.title}.`,
                        image: brand.image,
                        brand: {
                            '@type': 'Brand',
                            name: brand.name,
                        },
                        offers: {
                            '@type': 'AggregateOffer',
                            lowPrice:
                                brand.products && brand.products.length > 0
                                    ? Math.min(
                                          ...brand.products.map(
                                              (p) => p.sell_price,
                                          ),
                                      )
                                    : 0,
                            highPrice:
                                brand.products && brand.products.length > 0
                                    ? Math.max(
                                          ...brand.products.map(
                                              (p) => p.sell_price,
                                          ),
                                      )
                                    : 0,
                            priceCurrency: 'IDR',
                            offerCount: brand.products
                                ? brand.products.length
                                : 0,
                        },
                    })
                }}
            </component>
        </Head>

        <template v-if="setting?.maintenance_status === 'active'">
            <Maintenance />
        </template>
        <!-- Main Content -->
        <main class="relative w-full flex-1 bg-background" v-else>
            <!-- Banner & Floating Thumbnail Section -->
            <BrandBanner :brand="brand" />

            <!-- Mobile Tabs: Transaksi | Keterangan -->
            <div class="mx-auto mt-4 max-w-7xl px-3 sm:px-4 lg:hidden">
                <div
                    role="tablist"
                    aria-orientation="horizontal"
                    :aria-label="t('brand.pageSectionsAria')"
                    class="flex h-10 w-full items-center justify-center rounded-xl bg-muted p-1 text-muted-foreground"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeMobileTab === 'transaction'"
                        class="inline-flex w-full items-center justify-center rounded-lg px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :class="
                            activeMobileTab === 'transaction'
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMobileTab = 'transaction'"
                    >
                        {{ t('brand.tabTransaction') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeMobileTab === 'details'"
                        class="inline-flex w-full items-center justify-center rounded-lg px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :class="
                            activeMobileTab === 'details'
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeMobileTab = 'details'"
                    >
                        {{ t('brand.tabDetails') }}
                    </button>
                </div>
            </div>

            <!-- Main Order + Info Grid -->
            <div
                class="mx-auto mt-4 max-w-7xl px-3 sm:px-4 lg:mt-8 lg:px-6"
                :class="
                    activeMobileTab === 'transaction' ? 'pb-6 lg:pb-8' : 'pb-6'
                "
            >
                <div class="grid grid-cols-3 gap-4 md:gap-8">
                    <!-- Main Left 2 Columns: Order Steps -->
                    <div
                        class="col-span-3 min-w-0 flex-col gap-4 lg:col-span-2 lg:gap-8"
                        :class="
                            activeMobileTab === 'transaction'
                                ? 'flex'
                                : 'hidden lg:flex'
                        "
                    >
                        <!-- Step 1: Account Data -->
                        <AccountDataForm
                            :input-type="inputType"
                            :label-id="labelId"
                            :label-server="labelServer"
                            :server-options="serverOptions"
                            v-model:account-id="form.account_id"
                            v-model:server-id="form.server_id"
                            :form-errors="form.errors"
                            :resolved-username="resolvedUsername"
                            :check-error="checkError"
                            :is-loading-check="isLoadingCheck"
                        />

                        <!-- Step 2: Select Product -->
                        <ProductSelection
                            :products="brand.products || []"
                            v-model:selected-product="form.product_id"
                        />

                        <!-- Step 3: Payment Method -->
                        <PaymentMethodSelection
                            v-model:payment-type="form.payment_type"
                            v-model:selected-payment="form.payment_method"
                            :manual-bank="manualBank"
                            :payment-methods="paymentMethods"
                            :base-price="priceAfterDiscount"
                            :step-number="3"
                        />

                        <!-- Step 4: Contact Details -->
                        <ContactDetailsForm
                            v-model:email="form.email"
                            v-model:name="form.name"
                            v-model:phone="form.phone"
                            :form-errors="form.errors"
                            :step-number="4"
                        />

                        <!-- Step 5: Kode Promo -->
                        <section
                            id="step-promo"
                            class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 shadow-2xl md:scroll-mt-[7.5rem]"
                        >
                            <div
                                class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
                            >
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
                                >
                                    5
                                </div>
                                <h2
                                    class="px-4 py-2 text-sm/6 font-semibold text-card-foreground"
                                >
                                    {{ t('brand.stepPromo') }}
                                </h2>
                            </div>

                            <div class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="relative flex-1">
                                        <TicketPercent
                                            aria-hidden="true"
                                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                        />
                                        <Input
                                            v-model="voucherInput"
                                            :aria-label="t('brand.promoAria')"
                                            :placeholder="
                                                t('brand.promoPlaceholder')
                                            "
                                            class="h-9 rounded-lg border-border bg-input pl-9 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                                            :disabled="!!form.voucher_code"
                                            @keyup.enter="checkVoucher"
                                        />
                                    </div>
                                    <Button
                                        v-if="!form.voucher_code"
                                        type="button"
                                        class="bg-button-gradient h-9 shrink-0 rounded-lg border-0 px-4 text-xs font-semibold text-primary-foreground shadow-sm shadow-primary/20 transition-all hover:brightness-110"
                                        :disabled="
                                            isCheckingVoucher ||
                                            !voucherInput.trim()
                                        "
                                        @click="checkVoucher"
                                    >
                                        <Loader2
                                            v-if="isCheckingVoucher"
                                            aria-hidden="true"
                                            class="size-4 animate-spin"
                                        />
                                        <span v-else>{{
                                            t('brand.apply')
                                        }}</span>
                                    </Button>
                                    <Button
                                        v-else
                                        type="button"
                                        variant="destructive"
                                        class="h-9 shrink-0 rounded-lg px-4 text-xs font-semibold"
                                        @click="handleVoucherRemoved"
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
                                        v-if="form.voucher_code"
                                        class="mt-2 text-xs font-medium text-success"
                                    >
                                        {{
                                            t('brand.promoApplied', {
                                                code: form.voucher_code,
                                                amount: formatPrice(
                                                    discountAmount,
                                                ),
                                            })
                                        }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <!-- Cloudflare Turnstile Verification -->
                        <div
                            v-if="page.props.turnstile?.site_key"
                            class="rounded-xl border border-border/40 bg-storefront-card/50 p-4 shadow-2xl"
                        >
                            <TurnstileWidget
                                ref="turnstileRef"
                                v-model="form.cf_turnstile_response"
                                action="checkout"
                            />
                            <p
                                v-if="form.errors.cf_turnstile_response"
                                class="mt-2 text-center text-xs text-destructive"
                            >
                                {{ form.errors.cf_turnstile_response }}
                            </p>
                        </div>

                        <!-- Mobile Inline Help Card (Below Final Step, matching reference) -->
                        <div class="lg:hidden">
                            <ContactCS />
                        </div>
                    </div>

                    <!-- Right Column: Review, CS & Sticky Order Summary -->
                    <div class="col-span-3 min-w-0 lg:col-span-1">
                        <div
                            class="flex flex-col gap-4 lg:sticky lg:top-[118px]"
                        >
                            <!-- Desktop Sidebar Rating + Mobile Keterangan Tab Rating -->
                            <div
                                :class="
                                    activeMobileTab === 'details'
                                        ? 'block'
                                        : 'hidden lg:block'
                                "
                            >
                                <ReviewRating
                                    :rating="4.99"
                                    :totalReviews="10521"
                                />
                            </div>

                            <!-- Desktop Sidebar Help Card -->
                            <div class="hidden lg:block">
                                <ContactCS />
                            </div>

                            <!-- Desktop Sticky Order Summary & CTA -->
                            <div class="hidden lg:block">
                                <OrderSummary
                                    mode="desktop"
                                    :brand-name="brand.name"
                                    :brand-image="brand.image"
                                    :selected-product="
                                        selectedProductData as PPOBProductDataItem
                                    "
                                    :selected-payment="form.payment_method"
                                    :payment-type="form.payment_type"
                                    :total-amount="totalAmount"
                                    :discount-amount="discountAmount"
                                    :applied-voucher-code="form.voucher_code"
                                    :manual-bank="manualBank"
                                    :payment-methods="paymentMethods"
                                    :is-loading="form.processing"
                                    @checkout="handleCheckout"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mobile Sticky Bottom Checkout Bar + Expandable Summary Drawer -->
            <OrderSummary
                v-if="activeMobileTab === 'transaction'"
                mode="mobile-bar"
                :brand-name="brand.name"
                :brand-image="brand.image"
                :selected-product="selectedProductData as PPOBProductDataItem"
                :selected-payment="form.payment_method"
                :payment-type="form.payment_type"
                :total-amount="totalAmount"
                :discount-amount="discountAmount"
                :applied-voucher-code="form.voucher_code"
                :manual-bank="manualBank"
                :payment-methods="paymentMethods"
                :is-loading="form.processing"
                @checkout="handleCheckout"
            />

            <!-- Brand Description Card (Desktop below form + Mobile Keterangan tab) -->
            <div
                v-if="brand.description"
                class="mx-auto mb-6 max-w-7xl px-3 sm:px-4 lg:mt-4 lg:mb-8 lg:px-6"
                :class="
                    activeMobileTab === 'details' ? 'block' : 'hidden lg:block'
                "
            >
                <section
                    class="relative overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 text-card-foreground shadow-2xl"
                >
                    <div
                        class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
                    >
                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-primary-foreground"
                        >
                            <FileText aria-hidden="true" class="size-4" />
                        </div>
                        <h2
                            class="px-4 py-2 text-sm/6 font-semibold text-card-foreground"
                        >
                            {{
                                t('brand.descriptionTitle', {
                                    brand: brand.name,
                                })
                            }}
                        </h2>
                    </div>

                    <div class="p-4">
                        <div
                            class="relative"
                            :class="
                                hasLongDescription && !isDescriptionExpanded
                                    ? 'max-h-40 overflow-hidden'
                                    : ''
                            "
                        >
                            <div
                                v-html="sanitizeHtml(brand.description)"
                                class="overflow-x-auto text-sm leading-relaxed break-words text-card-foreground/90 [&_img]:h-auto [&_img]:max-w-full"
                            ></div>
                            <div
                                v-if="
                                    hasLongDescription && !isDescriptionExpanded
                                "
                                aria-hidden="true"
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-background/90 to-transparent"
                            />
                        </div>

                        <button
                            v-if="hasLongDescription"
                            type="button"
                            class="mt-3 h-8 w-full cursor-pointer text-sm font-medium text-primary transition-opacity hover:opacity-85 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            @click="
                                isDescriptionExpanded = !isDescriptionExpanded
                            "
                        >
                            {{
                                isDescriptionExpanded
                                    ? t('brand.hide')
                                    : t('brand.readMore')
                            }}
                        </button>
                    </div>
                </section>
            </div>

            <!-- FAQ Section (Desktop always visible + Mobile Keterangan tab) -->
            <div
                v-if="faqs.length > 0"
                class="mx-auto mb-8 max-w-7xl px-3 sm:px-4 lg:px-6"
                :class="
                    activeMobileTab === 'details' ? 'block' : 'hidden lg:block'
                "
            >
                <h2 class="pb-4 text-base font-semibold text-foreground">
                    {{ t('brand.faqTitle') }}
                </h2>
                <div class="space-y-2">
                    <Collapsible
                        v-for="faq in faqs"
                        :key="faq.id"
                        v-slot="{ open }"
                        class="overflow-hidden rounded-lg border border-border/50 bg-muted/50 text-card-foreground"
                    >
                        <CollapsibleTrigger
                            class="flex w-full cursor-pointer items-center justify-between gap-3 px-4 py-3 text-left text-sm/6 font-semibold transition-colors hover:bg-accent/40"
                        >
                            <span
                                class="min-w-0 break-words"
                                v-html="sanitizeHtml(faq.question)"
                            ></span>
                            <ChevronDown
                                class="size-4 shrink-0 text-muted-foreground transition-transform duration-200"
                                :class="{ 'rotate-180 text-primary': open }"
                            />
                        </CollapsibleTrigger>
                        <CollapsibleContent
                            class="border-t border-border/40 px-4 py-3 text-sm break-words text-muted-foreground"
                        >
                            <div v-html="sanitizeHtml(faq.answer)"></div>
                        </CollapsibleContent>
                    </Collapsible>
                </div>
            </div>
        </main>
    </div>
</template>
