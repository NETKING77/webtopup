<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Main/TransactionController';
import AccountDataForm from '@/components/brand-detail/AccountDataForm.vue';
import BrandBanner from '@/components/brand-detail/BrandBanner.vue';
import ContactCS from '@/components/brand-detail/ContactCS.vue';
import ContactDetailsForm from '@/components/brand-detail/ContactDetailsForm.vue';
import OrderSummary from '@/components/brand-detail/OrderSummary.vue';
import PaymentMethodSelection from '@/components/brand-detail/PaymentMethodSelection.vue';
import ProductSelection from '@/components/brand-detail/ProductSelection.vue';
import ReviewRating from '@/components/brand-detail/ReviewRating.vue';
import TurnstileWidget from '@/components/TurnstileWidget.vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { useMainLayout } from '@/composables/useMainLayout';
import { useSwal } from '@/composables/useSwal';
import { sanitizeHtml } from '@/lib/sanitize';
import MainLayout from '@/layouts/MainLayout.vue';
import { PPOBBrandDataItem, PPOBProductDataItem } from '@/types/cms/ppob';
import { FaqDataItem } from '@/types/cms/web';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import axios from 'axios';
import { ChevronDown } from 'lucide-vue-next';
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

useMainLayout({ showBackButton: true });

const Maintenance = defineAsyncComponent(
    () => import('@/pages/main/Maintenance.vue'),
);

const props = defineProps<{
    brand: PPOBBrandDataItem;
    faqs: FaqDataItem[];
}>();
const page = usePage();
const user = page.props.auth.user;
const setting = page.props.setting;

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
const activeMobileTab = ref<'transaction' | 'details'>('transaction');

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
            checkError.value =
                response.data.message || 'Game ID tidak ditemukan';
        }
    } catch (error: any) {
        if (isUnmounted || controller.signal.aborted || axios.isCancel(error)) {
            return;
        }
        resolvedUsername.value = null;
        checkError.value =
            error.response?.data?.message || 'Gagal mengecek Game ID';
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

// Calculate total with fee
const totalAmount = computed(() => {
    if (!selectedProductData.value) return 0;

    const basePrice = selectedProductData.value.sell_price;
    const priceAfterDiscount = Math.max(0, basePrice - discountAmount.value);

    // Manual payment has no fee
    if (form.payment_type === 'manual') {
        return priceAfterDiscount;
    }

    // Automatic payment - calculate fee
    if (!form.payment_method) return priceAfterDiscount;

    const method = paymentMethods.find((m) => m.id === form.payment_method);
    if (!method) return priceAfterDiscount;

    if (method.action === 'multiply') {
        // Multiply: price * fee, then add to base price
        const feeAmount = priceAfterDiscount * method.fee;
        return priceAfterDiscount + feeAmount;
    } else {
        // Add: flat fee
        return priceAfterDiscount + method.fee;
    }
});

const { toast } = useSwal();

const handleVoucherApplied = (code: string, discount: number) => {
    form.voucher_code = code;
    discountAmount.value = discount;
};

const handleVoucherRemoved = () => {
    form.voucher_code = null;
    discountAmount.value = 0;
};

const handleCheckout = () => {
    // Validation
    if (!form.account_id) {
        toast.fire({
            icon: 'error',
            title: `Mohon isi ${labelId.value}`,
        });
        return;
    }

    if (inputType.value === 'id+server' && !form.server_id) {
        toast.fire({
            icon: 'error',
            title: `Mohon isi ${labelServer.value}`,
        });
        return;
    }

    if (!form.product_id) {
        toast.fire({
            icon: 'error',
            title: 'Mohon pilih produk',
        });
        return;
    }

    if (!form.name || !form.phone) {
        toast.fire({
            icon: 'error',
            title: 'Mohon lengkapi data kontak',
        });
        return;
    }

    if (!form.payment_method) {
        toast.fire({
            icon: 'error',
            title: 'Mohon pilih metode pembayaran',
        });
        return;
    }

    form.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            toast.fire({
                icon: 'success',
                title: 'Transaksi berhasil dibuat',
            });
        },
        onError: (errors) => {
            turnstileRef.value?.reset();
            toast.fire({
                icon: 'error',
                title: errors.cf_turnstile_response
                    ? 'Verifikasi Cloudflare Turnstile gagal'
                    : errors.account_id
                      ? 'Game ID/Server tidak valid'
                      : errors.error || 'Terjadi kesalahan',
            });
        },
    });
};
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head>
            <title>{{ `${brand.name} - Top Up Murah & Cepat` }}</title>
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
                    aria-label="Bagian halaman produk"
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
                        Transaksi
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
                        Keterangan
                    </button>
                </div>
            </div>

            <!-- Main Order + Info Grid -->
            <div
                class="mx-auto mt-4 max-w-7xl px-3 pb-8 sm:px-4 lg:mt-8 lg:px-6"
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

                        <!-- Step 3: Contact Details -->
                        <ContactDetailsForm
                            v-model:email="form.email"
                            v-model:name="form.name"
                            v-model:phone="form.phone"
                            :form-errors="form.errors"
                        />

                        <!-- Step 4: Payment Method -->
                        <PaymentMethodSelection
                            v-model:payment-type="form.payment_type"
                            v-model:selected-payment="form.payment_method"
                            :manual-bank="manualBank"
                            :payment-methods="paymentMethods"
                        />

                        <!-- Cloudflare Turnstile Verification -->
                        <div
                            v-if="page.props.turnstile?.site_key"
                            class="rounded-xl border border-border/50 bg-card/60 p-4 shadow-xl"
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

                        <!-- Desktop Brand Description -->
                        <div
                            v-if="brand.description"
                            class="hidden overflow-hidden rounded-xl border border-border/50 bg-card/60 text-card-foreground shadow-xl lg:block"
                        >
                            <div
                                class="border-b border-border/50 bg-card px-4 py-2.5"
                            >
                                <h2
                                    class="text-sm/6 font-semibold text-card-foreground"
                                >
                                    Deskripsi
                                </h2>
                            </div>
                            <div
                                v-html="sanitizeHtml(brand.description)"
                                class="overflow-x-auto p-4 text-sm leading-relaxed break-words text-muted-foreground [&_img]:h-auto [&_img]:max-w-full"
                            ></div>
                        </div>
                    </div>

                    <!-- Right Column: Review, CS, Voucher & Sticky Order Summary -->
                    <div class="col-span-3 min-w-0 lg:col-span-1">
                        <div class="flex flex-col gap-5 lg:sticky lg:top-28">
                            <!-- Info Cards (Desktop sidebar + Mobile Keterangan tab) -->
                            <div
                                class="flex-col gap-5"
                                :class="
                                    activeMobileTab === 'details'
                                        ? 'flex'
                                        : 'hidden lg:flex'
                                "
                            >
                                <ReviewRating
                                    :rating="4.99"
                                    :totalReviews="10521"
                                />

                                <ContactCS />

                                <!-- Mobile Brand Description -->
                                <div
                                    v-if="brand.description"
                                    class="overflow-hidden rounded-xl border border-border/50 bg-card/60 text-card-foreground shadow-xl lg:hidden"
                                >
                                    <div
                                        class="border-b border-border/50 bg-card px-4 py-2.5"
                                    >
                                        <h2
                                            class="text-sm/6 font-semibold text-card-foreground"
                                        >
                                            Deskripsi
                                        </h2>
                                    </div>
                                    <div
                                        v-html="sanitizeHtml(brand.description)"
                                        class="overflow-x-auto p-4 text-sm leading-relaxed break-words text-muted-foreground [&_img]:h-auto [&_img]:max-w-full"
                                    ></div>
                                </div>
                            </div>

                            <!-- Voucher & Summary (Desktop sidebar + Mobile Transaksi tab) -->
                            <div
                                :class="
                                    activeMobileTab === 'transaction'
                                        ? 'block'
                                        : 'hidden lg:block'
                                "
                            >
                                <OrderSummary
                                    :brand-name="brand.name"
                                    :selected-product="
                                        selectedProductData as PPOBProductDataItem
                                    "
                                    :selected-payment="form.payment_method"
                                    :payment-type="form.payment_type"
                                    :total-amount="totalAmount"
                                    :manual-bank="manualBank"
                                    :payment-methods="paymentMethods"
                                    :is-loading="form.processing"
                                    :show-info-cards="false"
                                    @checkout="handleCheckout"
                                    @voucher-applied="handleVoucherApplied"
                                    @voucher-removed="handleVoucherRemoved"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FAQ Section (Desktop always visible + Mobile Keterangan tab) -->
            <div
                v-if="faqs.length > 0"
                class="mx-auto mb-8 max-w-7xl px-3 sm:px-4 lg:px-6"
                :class="
                    activeMobileTab === 'details' ? 'block' : 'hidden lg:block'
                "
            >
                <h2
                    class="mb-4 text-base font-semibold tracking-wider text-foreground uppercase sm:text-lg"
                >
                    Pertanyaan Umum
                </h2>
                <div class="space-y-2.5">
                    <Collapsible
                        v-for="faq in faqs"
                        :key="faq.id"
                        v-slot="{ open }"
                        class="overflow-hidden rounded-xl border border-border/50 bg-card/60 text-card-foreground shadow-sm"
                    >
                        <CollapsibleTrigger
                            class="flex w-full items-center justify-between gap-3 p-3.5 text-left text-sm font-semibold transition-colors hover:bg-accent/40 sm:p-4"
                        >
                            <span
                                class="min-w-0 break-words"
                                v-html="sanitizeHtml(faq.question)"
                            ></span>
                            <ChevronDown
                                class="size-4 shrink-0 text-primary transition-transform duration-200"
                                :class="{ 'rotate-180': open }"
                            />
                        </CollapsibleTrigger>
                        <CollapsibleContent
                            class="border-t border-border/40 p-3.5 text-sm break-words text-muted-foreground sm:p-4"
                        >
                            <div v-html="sanitizeHtml(faq.answer)"></div>
                        </CollapsibleContent>
                    </Collapsible>
                </div>
            </div>
        </main>
    </div>
</template>
