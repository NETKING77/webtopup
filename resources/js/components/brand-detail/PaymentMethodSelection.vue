<script setup lang="ts">
import { formatCurrency } from '@/lib/utils';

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
        class="overflow-hidden rounded-xl border border-border/60 bg-card shadow-sm"
    >
        <div
            class="flex items-center gap-3 border-b border-border/60 bg-payment-category-header px-5 py-3.5"
        >
            <span
                class="bg-button-gradient flex size-7 shrink-0 items-center justify-center rounded-lg text-sm font-bold text-primary-foreground shadow-sm"
                >4</span
            >
            <h2 class="text-base font-bold tracking-wide text-foreground">
                Pilih Metode Pembayaran
            </h2>
        </div>

        <div class="p-5 sm:p-6">
            <!-- Payment Type Selector -->
            <div
                class="mb-4 grid grid-cols-2 gap-2 rounded-xl border border-border/60 bg-secondary p-1.5"
            >
                <button
                    type="button"
                    :aria-pressed="paymentType === 'automatic'"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition-all duration-200"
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
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition-all duration-200"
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

            <!-- Payment Category Container -->
            <div
                class="rounded-xl border border-border/60 bg-payment-category p-3 text-payment-category-foreground"
            >
                <!-- Manual Payment - Bank Accounts -->
                <div v-if="paymentType === 'manual'" class="space-y-2.5">
                    <button
                        :key="manualBank.id"
                        type="button"
                        :aria-pressed="selectedPayment === manualBank.id"
                        class="flex w-full items-center gap-4 rounded-xl border-2 bg-payment-card p-3.5 text-payment-card-foreground transition-all duration-200"
                        :class="
                            selectedPayment === manualBank.id
                                ? 'border-primary shadow-sm ring-2 ring-primary/35'
                                : 'border-transparent hover:border-primary/60'
                        "
                        @click="
                            emit('update:selectedPayment', manualBank.id as any)
                        "
                    >
                        <div
                            class="flex h-10 w-16 shrink-0 items-center justify-center rounded-lg bg-white p-1.5 shadow-xs"
                        >
                            <img
                                :src="manualBank.img"
                                :alt="manualBank.name"
                                class="max-h-full max-w-full object-contain"
                                loading="lazy"
                            />
                        </div>
                        <div class="min-w-0 flex-1 text-left">
                            <div class="font-semibold text-foreground">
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
                            class="shrink-0 rounded-md bg-success/15 px-2.5 py-1 text-xs font-semibold text-success"
                        >
                            Biaya: Rp 0
                        </span>
                    </button>
                </div>

                <!-- Automatic Payment Methods -->
                <div v-else class="space-y-2.5">
                    <button
                        v-for="method in paymentMethods"
                        :key="method.id"
                        type="button"
                        :aria-pressed="selectedPayment === method.id"
                        class="flex w-full items-center gap-4 rounded-xl border-2 bg-payment-card p-3.5 text-payment-card-foreground transition-all duration-200"
                        :class="
                            selectedPayment === method.id
                                ? 'border-primary shadow-sm ring-2 ring-primary/35'
                                : 'border-transparent hover:border-primary/60'
                        "
                        @click="emit('update:selectedPayment', method.id)"
                    >
                        <div
                            class="flex h-10 w-16 shrink-0 items-center justify-center rounded-lg bg-white p-1.5 shadow-xs"
                        >
                            <img
                                :src="method.img"
                                :alt="method.name"
                                class="max-h-full max-w-full object-contain"
                                loading="lazy"
                            />
                        </div>
                        <span
                            class="min-w-0 flex-1 truncate text-left font-semibold text-foreground"
                        >
                            {{ method.name }}
                        </span>
                        <span
                            class="shrink-0 text-xs font-medium text-muted-foreground sm:text-sm dark:text-zinc-300"
                        >
                            Biaya:
                            {{
                                method.action === 'multiply'
                                    ? `${(method.fee * 100).toFixed(1)}%`
                                    : formatCurrency(method.fee)
                            }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
