<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useCurrency } from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import { useSwal } from '@/composables/useSwal';
import { PaymentDataItem } from '@/types/cms/main';
import { useForm, usePage } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import { Clock, Copy, ExternalLink, Upload } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    payment: PaymentDataItem;
    orderReference: string;
    totalAmount: number;
    updateUrl: string;
}>();

const page = usePage();
const setting = page.props.setting;
const { toast } = useSwal();
const { locale, t } = useLocale();
const { isUsd, formatPrice, formatIdr } = useCurrency();
const fileInput = ref<HTMLInputElement | null>(null);

const uploadForm = useForm({
    _method: 'put',
    image: null as File | null,
});

const copyToClipboard = (text: string) => {
    navigator.clipboard.writeText(text);
    toast.fire({
        icon: 'success',
        title: t('transaction.copiedToast'),
    });
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        uploadForm.image = target.files[0];
    }
};

const uploadProof = () => {
    if (!uploadForm.image) {
        toast.fire({
            icon: 'error',
            title: t('transaction.selectFileFirst'),
        });
        return;
    }

    uploadForm.post(props.updateUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset('image');
            toast.fire({
                icon: 'success',
                title: t('transaction.proofUploadSuccess'),
            });
        },
        onError: () => {
            toast.fire({
                icon: 'error',
                title: t('transaction.proofUploadFailed'),
            });
        },
    });
};
</script>

<template>
    <div
        class="rounded-lg border border-border/50 bg-card p-4 shadow-sm sm:p-6"
    >
        <h2 class="mb-4 text-base font-bold text-foreground sm:text-lg">
            {{ t('transaction.paymentInstructionsTitle') }}
        </h2>

        <!-- Midtrans Bank Transfer -->
        <div
            v-if="
                payment.driver === 'midtrans' &&
                payment.payment_type === 'bank_transfer'
            "
            class="space-y-4"
        >
            <div class="space-y-3 rounded-lg bg-muted/50 p-4">
                <p class="text-sm text-muted-foreground">
                    {{ t('transaction.transferToVa') }}
                </p>
                <div
                    v-if="payment.account_code"
                    class="flex items-center justify-between gap-2 border-b border-border/50 pb-2"
                >
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">
                            {{ t('transaction.companyCode') }}
                        </p>
                        <p
                            class="text-lg font-bold break-all text-foreground sm:text-xl"
                        >
                            {{ payment.account_code }}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        :aria-label="t('transaction.copyCompanyCode')"
                        @click="copyToClipboard(payment.account_code)"
                    >
                        <Copy aria-hidden="true" class="h-4 w-4" />
                    </Button>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">
                            {{ payment.channel.toUpperCase() }}
                        </p>
                        <p
                            class="text-lg font-bold break-all text-foreground sm:text-2xl"
                        >
                            {{ payment.account_number }}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        :aria-label="t('transaction.copyVaNumber')"
                        @click="copyToClipboard(payment.account_number)"
                    >
                        <Copy aria-hidden="true" class="h-4 w-4" />
                    </Button>
                </div>
            </div>

            <div class="rounded-lg bg-muted/50 p-4">
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.totalToPay') }}
                </p>
                <p class="text-2xl font-bold text-primary">
                    {{ formatPrice(totalAmount) }}
                </p>
                <p
                    v-if="isUsd"
                    class="mt-1 text-xs font-medium text-muted-foreground"
                >
                    {{
                        t('transaction.actualTransferIdr', {
                            amount: formatIdr(totalAmount),
                        })
                    }}
                </p>
            </div>

            <div
                class="flex items-center gap-3 rounded-xl border border-yellow-500/50 bg-yellow-500/10 p-3.5 text-yellow-600 shadow-[0_0_15px_rgba(234,179,8,0.1)] sm:gap-4 sm:p-5"
                v-if="payment?.paid_at === null"
            >
                <div
                    class="flex h-10 w-10 shrink-0 animate-pulse items-center justify-center rounded-full bg-yellow-500/20 sm:h-12 sm:w-12"
                >
                    <Clock class="h-5 w-5 text-yellow-600 sm:h-6 sm:w-6" />
                </div>

                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold tracking-wider uppercase opacity-80 sm:text-xs"
                    >
                        {{ t('transaction.paymentDeadline') }}
                    </p>
                    <p class="text-base font-black tabular-nums sm:text-xl">
                        {{
                            dayjs(payment.expired_at)
                                .locale(locale)
                                .format('DD MMM YYYY, HH:mm')
                        }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Midtrans QRIS -->
        <div
            v-else-if="
                payment.driver === 'midtrans' && payment.payment_type === 'qris'
            "
            class="space-y-4"
        >
            <div class="flex justify-center">
                <img
                    :src="payment.account_number"
                    alt="QR Code"
                    class="aspect-square h-auto w-full max-w-[240px] rounded-lg border border-border object-contain sm:max-w-[256px]"
                />
            </div>

            <div class="rounded-lg bg-muted/50 p-4">
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.totalToPay') }}
                </p>
                <p class="text-2xl font-bold text-primary">
                    {{ formatPrice(totalAmount) }}
                </p>
                <p
                    v-if="isUsd"
                    class="mt-1 text-xs font-medium text-muted-foreground"
                >
                    {{
                        t('transaction.actualTransferIdr', {
                            amount: formatIdr(totalAmount),
                        })
                    }}
                </p>
            </div>

            <div
                class="flex items-center gap-3 rounded-xl border border-yellow-500/50 bg-yellow-500/10 p-3.5 text-yellow-600 shadow-[0_0_15px_rgba(234,179,8,0.1)] sm:gap-4 sm:p-5"
                v-if="payment?.paid_at === null"
            >
                <div
                    class="flex h-10 w-10 shrink-0 animate-pulse items-center justify-center rounded-full bg-yellow-500/20 sm:h-12 sm:w-12"
                >
                    <Clock class="h-5 w-5 text-yellow-600 sm:h-6 sm:w-6" />
                </div>

                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold tracking-wider uppercase opacity-80 sm:text-xs"
                    >
                        {{ t('transaction.paymentDeadline') }}
                    </p>
                    <p class="text-base font-black tabular-nums sm:text-xl">
                        {{
                            dayjs(payment.expired_at)
                                .locale(locale)
                                .format('DD MMM YYYY, HH:mm')
                        }}
                    </p>
                </div>
            </div>

            <div class="rounded-lg bg-blue-500/10 p-3 text-xs text-blue-600">
                <p class="font-medium">{{ t('transaction.howToPay') }}</p>
                <ol class="mt-2 ml-4 list-decimal space-y-1">
                    <li>{{ t('transaction.qrisStep1') }}</li>
                    <li>{{ t('transaction.qrisStep2') }}</li>
                    <li>{{ t('transaction.qrisStep3') }}</li>
                    <li>{{ t('transaction.qrisStep4') }}</li>
                </ol>
            </div>
        </div>

        <!-- Kasera Pay (QRIS & Virtual Account) -->
        <div v-else-if="payment.driver === 'kasera'" class="space-y-4">
            <div
                v-if="
                    payment.payment_type === 'bank_transfer' &&
                    payment.account_number &&
                    !payment.account_number.startsWith('http')
                "
                class="rounded-lg bg-muted/50 p-4"
            >
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.transferToVaKasera') }}
                </p>
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">
                            {{ payment.channel.toUpperCase() }}
                        </p>
                        <p
                            class="text-lg font-bold break-all text-foreground sm:text-2xl"
                        >
                            {{ payment.account_number }}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="shrink-0"
                        :aria-label="t('transaction.copyVaNumber')"
                        @click="copyToClipboard(payment.account_number)"
                    >
                        <Copy aria-hidden="true" class="h-4 w-4" />
                    </Button>
                </div>
            </div>

            <div class="rounded-lg bg-muted/50 p-4">
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.totalToPay') }}
                </p>
                <p class="text-2xl font-bold text-primary">
                    {{ formatPrice(totalAmount) }}
                </p>
                <p
                    v-if="isUsd"
                    class="mt-1 text-xs font-medium text-muted-foreground"
                >
                    {{
                        t('transaction.actualTransferIdr', {
                            amount: formatIdr(totalAmount),
                        })
                    }}
                </p>
            </div>

            <div v-if="payment.account_code" class="space-y-2">
                <Button class="w-full" size="lg" as-child>
                    <a
                        :href="payment.account_code"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <ExternalLink class="mr-2 h-4 w-4" />
                        {{
                            payment.payment_type === 'qris'
                                ? t('transaction.openKaseraQris')
                                : t('transaction.openKaseraPayment')
                        }}
                    </a>
                </Button>
                <p class="text-center text-xs text-muted-foreground">
                    {{ t('transaction.kaseraHint') }}
                </p>
            </div>

            <div
                class="flex items-center gap-3 rounded-xl border border-yellow-500/50 bg-yellow-500/10 p-3.5 text-yellow-600 shadow-[0_0_15px_rgba(234,179,8,0.1)] sm:gap-4 sm:p-5"
                v-if="payment?.paid_at === null"
            >
                <div
                    class="flex h-10 w-10 shrink-0 animate-pulse items-center justify-center rounded-full bg-yellow-500/20 sm:h-12 sm:w-12"
                >
                    <Clock class="h-5 w-5 text-yellow-600 sm:h-6 sm:w-6" />
                </div>

                <div class="min-w-0">
                    <p
                        class="text-[11px] font-bold tracking-wider uppercase opacity-80 sm:text-xs"
                    >
                        {{ t('transaction.paymentDeadline') }}
                    </p>
                    <p class="text-base font-black tabular-nums sm:text-xl">
                        {{
                            dayjs(payment.expired_at)
                                .locale(locale)
                                .format('DD MMM YYYY, HH:mm')
                        }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Manual Payment -->
        <div v-else-if="payment.driver === 'manual'" class="space-y-4">
            <div
                class="rounded-lg bg-muted/50 p-4"
                v-if="setting.manual_transfer_type === 'rekening'"
            >
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.transferToAccount') }}
                </p>
                <div class="space-y-2">
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('transaction.bank') }}
                        </p>
                        <p class="text-lg font-bold text-foreground">
                            {{ payment.channel.toUpperCase() }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs text-muted-foreground">
                                {{ t('transaction.accountNumber') }}
                            </p>
                            <p
                                class="text-lg font-bold break-all text-foreground sm:text-xl"
                            >
                                {{ payment.account_number }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="shrink-0"
                            :aria-label="t('transaction.copyAccountNumber')"
                            @click="copyToClipboard(payment.account_number)"
                        >
                            <Copy aria-hidden="true" class="h-4 w-4" />
                        </Button>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ t('transaction.accountName') }}
                        </p>
                        <p class="font-medium text-foreground">
                            {{ payment.account_code }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="rounded-lg bg-muted/50 p-4"
                v-else-if="setting.manual_transfer_type === 'qris'"
            >
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.scanQrToPay') }}
                </p>
                <div>
                    <p class="text-xs text-muted-foreground">
                        {{ t('transaction.accountName') }}
                    </p>
                    <p class="font-medium text-foreground">
                        {{ payment.account_code }}
                    </p>
                </div>
                <div class="mt-3 flex justify-center">
                    <img
                        :src="setting.manual_transfer_bank_logo"
                        alt="QR Code"
                        class="h-auto w-full max-w-[240px] rounded-lg border border-border object-contain sm:max-w-[256px]"
                    />
                </div>
            </div>

            <div class="rounded-lg bg-muted/50 p-4">
                <p class="mb-2 text-sm text-muted-foreground">
                    {{ t('transaction.totalToPay') }}
                </p>
                <p class="text-2xl font-bold text-primary">
                    {{ formatPrice(totalAmount) }}
                </p>
                <p
                    v-if="isUsd"
                    class="mt-1 text-xs font-medium text-muted-foreground"
                >
                    {{
                        t('transaction.actualTransferIdr', {
                            amount: formatIdr(totalAmount),
                        })
                    }}
                </p>
            </div>

            <!-- Upload Proof -->
            <div v-if="updateUrl" class="space-y-2">
                <Label for="payment-proof-upload">{{
                    t('transaction.uploadProofLabel')
                }}</Label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        id="payment-proof-upload"
                        ref="fileInput"
                        type="file"
                        accept="image/*"
                        class="hidden"
                        @change="handleFileChange"
                    />
                    <Button
                        variant="outline"
                        class="min-w-0 flex-1 justify-start"
                        @click="fileInput?.click()"
                    >
                        <Upload class="mr-2 h-4 w-4 shrink-0" />
                        <span class="truncate">
                            {{
                                uploadForm.image
                                    ? uploadForm.image.name
                                    : t('transaction.chooseFile')
                            }}
                        </span>
                    </Button>
                    <Button
                        class="w-full shrink-0 sm:w-auto"
                        :disabled="!uploadForm.image"
                        @click="uploadProof"
                    >
                        {{ t('transaction.upload') }}
                    </Button>
                </div>
                <p class="text-xs text-muted-foreground">
                    {{ t('transaction.proofFormatHint') }}
                </p>
            </div>

            <div v-if="payment.image" class="space-y-1">
                <p class="text-sm text-muted-foreground">
                    {{ t('transaction.uploadedProof') }}
                </p>
                <img
                    :src="payment.image"
                    :alt="t('transaction.proofAlt')"
                    class="h-48 w-full rounded-lg border border-border object-cover"
                />
            </div>

            <div
                class="rounded-lg bg-yellow-500/10 p-3 text-xs text-yellow-600"
            >
                <p class="font-medium">
                    ⚠️ {{ t('transaction.importantTitle') }}
                </p>
                <p class="mt-1">
                    {{ t('transaction.manualImportantNote') }}
                </p>
            </div>
        </div>
    </div>
</template>
