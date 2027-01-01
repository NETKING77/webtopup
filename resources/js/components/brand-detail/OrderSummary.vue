<script setup lang="ts">
import { checkVoucher as checkVoucherRoute } from '@/actions/App/Http/Controllers/Main/TransactionController';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCurrency } from '@/lib/utils';
import { PPOBProductDataItem } from '@/types/cms/ppob';
import axios from 'axios';
import { BadgeCheck, Loader2, TicketPercent } from 'lucide-vue-next';
import { ref, watch } from 'vue';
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
        selectedProduct: PPOBProductDataItem | null;
        selectedPayment: string | null;
        paymentType: 'manual' | 'automatic';
        totalAmount: number;
        manualBank: ManualBank;
        paymentMethods: PaymentMethod[];
        isLoading?: boolean;
        showInfoCards?: boolean;
    }>(),
    {
        isLoading: false,
        showInfoCards: true,
    },
);

const emit = defineEmits<{
    checkout: [];
    'voucher-applied': [code: string, discount: number];
    'voucher-removed': [];
}>();

const voucherCode = ref('');
const voucherError = ref<string | null>(null);
const discountAmount = ref(0);
const isCheckingVoucher = ref(false);
const appliedVoucherCode = ref<string | null>(null);

const checkVoucher = async () => {
    if (!voucherCode.value) return;

    if (!props.selectedProduct) {
        voucherError.value = 'Pilih produk terlebih dahulu';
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
            discountAmount.value = response.data.data.discount_amount;
            appliedVoucherCode.value = response.data.data.voucher_code;
            emit(
                'voucher-applied',
                response.data.data.voucher_code,
                response.data.data.discount_amount,
            );
        }
    } catch (error: any) {
        voucherError.value =
            error.response?.data?.message || 'Voucher tidak valid';
        discountAmount.value = 0;
        appliedVoucherCode.value = null;
        emit('voucher-removed');
    } finally {
        isCheckingVoucher.value = false;
    }
};

const removeVoucher = () => {
    voucherCode.value = '';
    discountAmount.value = 0;
    appliedVoucherCode.value = null;
    voucherError.value = null;
    emit('voucher-removed');
};

const getPaymentName = () => {
    if (!props.selectedPayment) return null;

    if (props.paymentType === 'manual') {
        return props.manualBank.name;
    } else {
        return props.paymentMethods.find((p) => p.id === props.selectedPayment)
            ?.name;
    }
};

// Reset voucher if product changes (optional, but safer due to min purchase checks)
watch(
    () => props.selectedProduct,
    () => {
        if (appliedVoucherCode.value) {
            // Re-check or remove? Better to remove to force re-validation or just re-validate silently?
            // For simplicity, let's remove and ask user to re-apply or keep it if we want to be fancy.
            // Let's remove to ensure validity with new price.
            removeVoucher();
        }
    },
);
</script>

<template>
    <div class="space-y-5">
        <template v-if="showInfoCards">
            <ReviewRating :rating="4.99" :totalReviews="10521" />

            <ContactCS />
        </template>

        <!-- Voucher Section -->
        <div
            class="overflow-hidden rounded-xl border border-border/50 bg-card/60 shadow-xl"
        >
            <div
                class="flex items-center overflow-hidden rounded-t-xl border-b border-border/50 bg-card"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-primary-foreground"
                >
                    <TicketPercent aria-hidden="true" class="size-4" />
                </div>
                <h3
                    class="px-4 py-2 text-sm/6 font-semibold text-card-foreground"
                >
                    Kode Promo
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
                            aria-label="Kode voucher"
                            placeholder="Ketik Kode Promo Kamu"
                            class="h-9 rounded-lg border-border bg-input pl-9 text-xs"
                            :disabled="!!appliedVoucherCode"
                            @keyup.enter="checkVoucher"
                        />
                    </div>
                    <Button
                        v-if="!appliedVoucherCode"
                        type="button"
                        variant="secondary"
                        class="h-9 border border-border/60 text-xs font-semibold"
                        @click="checkVoucher"
                        :disabled="isCheckingVoucher || !voucherCode"
                    >
                        <Loader2
                            v-if="isCheckingVoucher"
                            aria-hidden="true"
                            class="size-4 animate-spin"
                        />
                        <span v-else>Gunakan</span>
                    </Button>
                    <Button
                        v-else
                        type="button"
                        variant="destructive"
                        class="h-9 text-xs font-semibold"
                        @click="removeVoucher"
                    >
                        Hapus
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
                        v-if="appliedVoucherCode"
                        class="mt-2 text-xs text-success"
                    >
                        Voucher berhasil digunakan! Hemat
                        {{ formatCurrency(discountAmount) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Sticky Order Summary Card -->
        <div
            class="overflow-hidden rounded-xl border border-border/50 bg-card/60 shadow-xl"
        >
            <div
                class="flex items-center overflow-hidden rounded-t-xl border-b border-border/50 bg-card"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-primary-foreground"
                >
                    <BadgeCheck aria-hidden="true" class="size-4" />
                </div>
                <h3
                    class="px-4 py-2 text-sm/6 font-semibold text-card-foreground"
                >
                    Ringkasan Pesanan
                </h3>
            </div>

            <div class="p-4">
                <div
                    v-if="!selectedProduct"
                    class="rounded-lg border border-dashed border-border/70 bg-secondary/50 px-4 py-5 text-center text-xs text-muted-foreground"
                >
                    Belum ada item produk yang dipilih.
                </div>

                <div v-else class="space-y-2.5 text-xs sm:text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="shrink-0 text-muted-foreground"
                            >Produk</span
                        >
                        <span
                            class="min-w-0 text-right font-semibold break-words text-foreground"
                        >
                            {{ brandName }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-3">
                        <span class="shrink-0 text-muted-foreground">Item</span>
                        <span
                            class="min-w-0 text-right font-semibold break-words text-foreground"
                        >
                            {{ selectedProduct.name }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-3">
                        <span class="text-muted-foreground">Harga</span>
                        <span class="font-medium text-foreground">
                            {{ formatCurrency(selectedProduct.sell_price) }}
                        </span>
                    </div>

                    <div
                        v-if="appliedVoucherCode"
                        class="flex justify-between gap-3 text-success"
                    >
                        <span class="font-medium">Diskon</span>
                        <span class="font-semibold">
                            -{{ formatCurrency(discountAmount) }}
                        </span>
                    </div>

                    <div
                        v-if="selectedPayment"
                        class="flex justify-between gap-3"
                    >
                        <span class="text-muted-foreground">Pembayaran</span>
                        <span class="text-right font-medium text-foreground">
                            {{ getPaymentName() }}
                        </span>
                    </div>

                    <div
                        v-if="selectedPayment && paymentType === 'automatic'"
                        class="flex justify-between gap-3"
                    >
                        <span class="text-muted-foreground">Biaya</span>
                        <span class="font-medium text-foreground">
                            {{
                                formatCurrency(
                                    Math.max(
                                        0,
                                        totalAmount +
                                            discountAmount -
                                            selectedProduct.sell_price,
                                    ),
                                )
                            }}
                        </span>
                    </div>

                    <div class="border-t border-dashed border-border/70 pt-3">
                        <div class="flex justify-between text-base font-bold">
                            <span class="text-foreground"
                                >Total Pembayaran</span
                            >
                            <span class="text-primary">
                                {{ formatCurrency(totalAmount) }}
                            </span>
                        </div>
                    </div>
                </div>

                <Button
                    class="bg-button-gradient mt-4 h-10 w-full border-0 font-semibold text-primary-foreground shadow-md shadow-primary/25 transition-all hover:brightness-110"
                    @click="emit('checkout')"
                    :disabled="isLoading"
                >
                    <Loader2
                        v-if="isLoading"
                        class="mr-2 size-4 animate-spin"
                    />
                    <BadgeCheck v-else class="mr-2 size-4" />
                    {{ isLoading ? 'Memproses...' : 'Pesan Sekarang!' }}
                </Button>
            </div>
        </div>
    </div>
</template>
