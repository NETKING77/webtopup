<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { ref } from 'vue';

defineProps<{
    balance: number;
}>();

const { t } = useLocale();
const { formatPrice } = useCurrency();

const depositAmount = ref('');
const selectedPayment = ref<string | null>(null);

const paymentMethods = [
    { id: 'dana', name: 'DANA', fee: 500 },
    { id: 'ovo', name: 'OVO', fee: 500 },
    { id: 'gopay', name: 'GoPay', fee: 500 },
    { id: 'va_bca', name: 'Virtual Account BCA', fee: 4000 },
    { id: 'va_mandiri', name: 'Virtual Account Mandiri', fee: 4000 },
];

const handleDeposit = () => {
    if (!depositAmount.value) {
        alert(t('profile.alertEnterAmount'));
        return;
    }
    if (!selectedPayment.value) {
        alert(t('profile.alertSelectPayment'));
        return;
    }
    alert(t('profile.alertComingSoon'));
};
</script>

<template>
    <div
        class="rounded-lg border border-border/50 bg-card p-4 shadow-sm sm:p-6"
    >
        <h2 class="mb-5 text-base font-bold text-foreground sm:mb-6 sm:text-lg">
            {{ t('profile.depositBalance') }}
        </h2>

        <!-- Current Balance -->
        <div
            class="mb-6 rounded-lg bg-gradient-to-r from-primary to-primary/80 p-4 text-white sm:p-6"
        >
            <p class="mb-2 text-sm opacity-90">
                {{ t('profile.currentBalance') }}
            </p>
            <p class="text-2xl font-bold break-words sm:text-3xl">
                {{ formatPrice(balance) }}
            </p>
        </div>

        <!-- Deposit Form -->
        <form class="space-y-4" @submit.prevent="handleDeposit">
            <div>
                <Label for="depositAmount">{{
                    t('profile.depositAmount')
                }}</Label>
                <Input
                    id="depositAmount"
                    v-model="depositAmount"
                    type="number"
                    :placeholder="t('profile.depositAmountPlaceholder')"
                    class="mt-1"
                />
            </div>

            <div>
                <Label>{{ t('profile.paymentMethod') }}</Label>
                <div class="mt-2 space-y-2">
                    <button
                        v-for="method in paymentMethods"
                        :key="method.id"
                        type="button"
                        class="flex w-full flex-wrap items-center justify-between gap-2 rounded-lg border-2 p-3 transition-all sm:p-4"
                        :class="
                            selectedPayment === method.id
                                ? 'border-primary bg-primary/5'
                                : 'border-border/50 hover:border-primary'
                        "
                        @click="selectedPayment = method.id"
                    >
                        <span class="font-medium text-foreground">
                            {{ method.name }}
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ t('profile.feePrefix') }}
                            {{ formatPrice(method.fee) }}
                        </span>
                    </button>
                </div>
            </div>

            <Button type="submit" class="w-full bg-primary hover:bg-primary/90">
                {{ t('profile.depositNow') }}
            </Button>
        </form>
    </div>
</template>
