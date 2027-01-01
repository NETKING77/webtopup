<script setup lang="ts">
import { formatCurrency } from '@/lib/utils';
import { Check } from 'lucide-vue-next';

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

defineProps<{
    paymentType: 'manual' | 'automatic';
    selectedPayment: string | null;
    manualBank: ManualBank;
    paymentMethods: PaymentMethod[];
}>();

const emit = defineEmits<{
    'update:paymentType': [value: 'manual' | 'automatic'];
    'update:selectedPayment': [value: string | null];
}>();

const handlePaymentTypeChange = (type: 'manual' | 'automatic') => {
    emit('update:paymentType', type);
    emit('update:selectedPayment', null);
};
</script>

<template>
    <section
        id="step-payment"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/50 bg-card/60 shadow-xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/50 bg-card"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                4
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                Pilih Pembayaran
            </h2>
        </div>

        <div class="p-4 sm:p-5">
            <!-- Payment Type Selector -->
            <div
                class="mb-4 grid grid-cols-1 gap-1.5 rounded-xl border border-border/60 bg-secondary p-1 min-[380px]:grid-cols-2 sm:gap-2"
            >
                <button
                    type="button"
                    :aria-pressed="paymentType === 'automatic'"
                    class="rounded-lg px-3 py-2 text-xs font-semibold transition-all duration-200 sm:text-sm"
                    :class="
                        paymentType === 'automatic'
                            ? 'bg-button-gradient text-primary-foreground shadow-sm'
                            : 'text-muted-foreground hover:bg-accent/60 hover:text-foreground'
                    "
                    @click="handlePaymentTypeChange('automatic')"
                >
                    Otomatis
                </button>
                <button
                    type="button"
                    :aria-pressed="paymentType === 'manual'"
                    class="rounded-lg px-3 py-2 text-xs font-semibold transition-all duration-200 sm:text-sm"
                    :class="
                        paymentType === 'manual'
                            ? 'bg-button-gradient text-primary-foreground shadow-sm'
                            : 'text-muted-foreground hover:bg-accent/60 hover:text-foreground'
                    "
                    @click="handlePaymentTypeChange('manual')"
                >
                    Manual (Transfer Bank / QRIS)
                </button>
            </div>

            <!-- Layered Payment Category Panel -->
            <div
                class="overflow-hidden rounded-xl border border-border/60 bg-payment-category text-payment-category-foreground"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-1.5 border-b border-border/50 bg-payment-category-header px-3 py-2.5 sm:px-4"
                >
                    <span
                        class="text-xs font-semibold tracking-wider text-foreground uppercase"
                    >
                        {{
                            paymentType === 'manual'
                                ? 'Transfer Manual / QRIS'
                                : 'Virtual Account & QRIS Otomatis'
                        }}
                    </span>
                    <span class="text-[11px] text-muted-foreground">
                        {{
                            paymentType === 'manual'
                                ? 'Verifikasi Admin'
                                : 'Dicek Otomatis'
                        }}
                    </span>
                </div>

                <!-- Manual Payment - Bank Accounts -->
                <div v-if="paymentType === 'manual'" class="p-2.5 sm:p-3">
                    <button
                        :key="manualBank.id"
                        type="button"
                        :aria-pressed="selectedPayment === manualBank.id"
                        class="relative flex w-full flex-wrap items-center gap-2.5 rounded-xl bg-payment-card p-3 text-left text-payment-card-foreground transition-all duration-200 sm:flex-nowrap sm:gap-3.5 sm:p-3.5"
                        :class="
                            selectedPayment === manualBank.id
                                ? 'shadow-sm ring-2 ring-primary ring-offset-2 ring-offset-payment-category'
                                : 'border border-border/40 hover:ring-2 hover:ring-primary/70'
                        "
                        @click="
                            emit('update:selectedPayment', manualBank.id as any)
                        "
                    >
                        <span
                            v-if="selectedPayment === manualBank.id"
                            aria-hidden="true"
                            class="absolute top-0 right-0 flex size-6 items-center justify-center rounded-tr-xl rounded-bl-lg bg-primary text-primary-foreground"
                        >
                            <Check class="size-3.5 stroke-[3]" />
                        </span>

                        <div
                            class="flex h-9 w-12 shrink-0 items-center justify-center rounded-lg bg-white p-1 shadow-xs sm:h-10 sm:w-16 sm:p-1.5"
                        >
                            <img
                                :src="manualBank.img"
                                :alt="manualBank.name"
                                class="max-h-full max-w-full object-contain"
                                loading="lazy"
                            />
                        </div>
                        <div class="min-w-[110px] flex-1 pr-4">
                            <div
                                class="text-sm font-semibold text-payment-card-foreground"
                            >
                                {{ manualBank.name }}
                            </div>
                            <div
                                class="truncate text-xs text-muted-foreground dark:text-zinc-300"
                            >
                                {{
                                    manualBank.account_number
                                        ? manualBank.account_number + ' - '
                                        : ''
                                }}
                                {{ manualBank.account_name }}
                            </div>
                        </div>
                        <span
                            class="ml-auto shrink-0 rounded-md bg-success/15 px-2 py-1 text-xs font-semibold text-success"
                        >
                            Biaya Rp 0
                        </span>
                    </button>
                </div>

                <!-- Automatic Payment Methods -->
                <div
                    v-else
                    class="grid grid-cols-1 gap-2.5 p-2.5 sm:grid-cols-2 sm:p-3"
                >
                    <button
                        v-for="method in paymentMethods"
                        :key="method.id"
                        type="button"
                        :aria-pressed="selectedPayment === method.id"
                        class="relative flex flex-col justify-between gap-2.5 rounded-xl bg-payment-card p-3.5 text-left text-payment-card-foreground transition-all duration-200"
                        :class="
                            selectedPayment === method.id
                                ? 'shadow-sm ring-2 ring-primary ring-offset-2 ring-offset-payment-category'
                                : 'border border-border/40 hover:ring-2 hover:ring-primary/70'
                        "
                        @click="emit('update:selectedPayment', method.id)"
                    >
                        <span
                            v-if="selectedPayment === method.id"
                            aria-hidden="true"
                            class="absolute top-0 right-0 flex size-6 items-center justify-center rounded-tr-xl rounded-bl-lg bg-primary text-primary-foreground"
                        >
                            <Check class="size-3.5 stroke-[3]" />
                        </span>

                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <div
                                class="flex h-8 w-16 shrink-0 items-center justify-center rounded-md bg-white px-2 py-1 shadow-xs"
                            >
                                <img
                                    :src="method.img"
                                    :alt="method.name"
                                    class="max-h-full max-w-full object-contain"
                                    loading="lazy"
                                />
                            </div>
                            <span
                                class="pr-4 text-xs font-semibold text-primary"
                            >
                                +{{
                                    method.action === 'multiply'
                                        ? `${(method.fee * 100).toFixed(1)}%`
                                        : formatCurrency(method.fee)
                                }}
                            </span>
                        </div>

                        <div
                            class="border-t border-border/40 pt-2 text-xs font-semibold text-payment-card-foreground"
                        >
                            {{ method.name }}
                        </div>
                    </button>
                </div>

                <!-- Payment Category Footer Strip -->
                <div
                    class="flex items-center justify-between border-t border-border/40 bg-payment-category-footer px-4 py-2 text-[11px] text-muted-foreground dark:text-zinc-300"
                >
                    <span>
                        {{
                            paymentType === 'manual'
                                ? 'Tanpa biaya admin tambahan'
                                : 'Konfirmasi pembayaran otomatis 24 jam'
                        }}
                    </span>
                </div>
            </div>
        </div>
    </section>
</template>
