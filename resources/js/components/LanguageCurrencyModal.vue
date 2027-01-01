<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    syncDefaultCurrencyForLocale,
    useCurrency,
    type Currency,
} from '@/composables/useCurrency';
import { useLocale } from '@/composables/useLocale';
import type { Locale } from '@/i18n';
import { Check } from 'lucide-vue-next';
import { ref } from 'vue';

withDefaults(
    defineProps<{
        compact?: boolean;
    }>(),
    {
        compact: false,
    },
);

const open = ref(false);
const { locale, setLocale, t } = useLocale();
const { currency, isUsd, exchangeRate, setCurrency, formatIdr } = useCurrency();

const languages: Array<{ code: Locale; label: string }> = [
    { code: 'id', label: 'ID' },
    { code: 'en', label: 'EN' },
];

const currencies: Array<{ code: Currency; label: string }> = [
    { code: 'IDR', label: 'IDR' },
    { code: 'USD', label: 'USD' },
];

const selectLanguage = (code: Locale) => {
    setLocale(code);
    syncDefaultCurrencyForLocale(code);
};

const selectCurrency = (code: Currency) => {
    setCurrency(code, { manual: true });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <button
                type="button"
                :aria-label="t('localeModal.triggerAria')"
                data-test="language-currency-trigger"
                :class="[
                    'inline-flex h-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-border/70 bg-background/40 text-foreground transition-colors hover:border-primary/80 hover:bg-accent/70 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none',
                    compact
                        ? 'gap-1.5 px-2.5 text-xs font-bold min-[380px]:px-3'
                        : 'gap-2 px-3.5 text-xs font-bold tracking-wide sm:text-sm',
                ]"
            >
                <!-- Circular Active Language Flag -->
                <span
                    aria-hidden="true"
                    class="inline-flex size-5 shrink-0 overflow-hidden rounded-full ring-1 ring-border/60"
                >
                    <svg
                        v-if="locale === 'id'"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 32 32"
                        class="size-full"
                    >
                        <rect width="32" height="16" fill="#E11D2E" />
                        <rect y="16" width="32" height="16" fill="#FFFFFF" />
                    </svg>
                    <svg
                        v-else
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 32 32"
                        class="size-full"
                    >
                        <rect width="32" height="32" fill="#012169" />
                        <path
                            d="M0 0L32 32M32 0L0 32"
                            stroke="#FFFFFF"
                            stroke-width="5.5"
                        />
                        <path
                            d="M0 0L32 32M32 0L0 32"
                            stroke="#C8102E"
                            stroke-width="2.5"
                        />
                        <path
                            d="M16 0V32M0 16H32"
                            stroke="#FFFFFF"
                            stroke-width="8"
                        />
                        <path
                            d="M16 0V32M0 16H32"
                            stroke="#C8102E"
                            stroke-width="4.5"
                        />
                    </svg>
                </span>

                <span class="whitespace-nowrap">
                    {{ locale.toUpperCase() }}
                    <span
                        :class="
                            compact ? 'hidden min-[380px]:inline' : 'inline'
                        "
                    >
                        / {{ currency }}
                    </span>
                </span>
            </button>
        </DialogTrigger>

        <DialogContent
            class="border-border/60 bg-secondary p-5 text-foreground shadow-2xl sm:max-w-xl sm:rounded-2xl sm:p-6"
        >
            <DialogHeader class="sr-only">
                <DialogTitle>{{ t('localeModal.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('localeModal.description') }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-6 pt-1">
                <!-- Language Section -->
                <div>
                    <h3 class="mb-3 text-base font-bold text-foreground">
                        {{ t('localeModal.languageHeading') }}
                    </h3>
                    <div
                        role="radiogroup"
                        :aria-label="t('localeModal.languageHeading')"
                        class="grid grid-cols-2 gap-3"
                    >
                        <button
                            v-for="lang in languages"
                            :key="lang.code"
                            type="button"
                            role="radio"
                            :aria-checked="locale === lang.code"
                            :data-test="`locale-option-${lang.code}`"
                            class="flex h-12 cursor-pointer items-center justify-between rounded-xl px-3.5 text-left transition-all focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none sm:h-13 sm:px-4"
                            :class="
                                locale === lang.code
                                    ? 'border-2 border-primary bg-primary/10 text-foreground shadow-xs'
                                    : 'border border-border/70 bg-background/25 text-foreground/85 hover:border-border hover:bg-accent/50'
                            "
                            @click="selectLanguage(lang.code)"
                        >
                            <span class="flex items-center gap-3">
                                <span
                                    aria-hidden="true"
                                    class="inline-flex size-6 shrink-0 overflow-hidden rounded-full ring-1 ring-border/60"
                                >
                                    <svg
                                        v-if="lang.code === 'id'"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 32 32"
                                        class="size-full"
                                    >
                                        <rect
                                            width="32"
                                            height="16"
                                            fill="#E11D2E"
                                        />
                                        <rect
                                            y="16"
                                            width="32"
                                            height="16"
                                            fill="#FFFFFF"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 32 32"
                                        class="size-full"
                                    >
                                        <rect
                                            width="32"
                                            height="32"
                                            fill="#012169"
                                        />
                                        <path
                                            d="M0 0L32 32M32 0L0 32"
                                            stroke="#FFFFFF"
                                            stroke-width="5.5"
                                        />
                                        <path
                                            d="M0 0L32 32M32 0L0 32"
                                            stroke="#C8102E"
                                            stroke-width="2.5"
                                        />
                                        <path
                                            d="M16 0V32M0 16H32"
                                            stroke="#FFFFFF"
                                            stroke-width="8"
                                        />
                                        <path
                                            d="M16 0V32M0 16H32"
                                            stroke="#C8102E"
                                            stroke-width="4.5"
                                        />
                                    </svg>
                                </span>
                                <span
                                    class="text-sm font-bold tracking-wide sm:text-base"
                                >
                                    {{ lang.label }}
                                </span>
                            </span>

                            <Check
                                v-if="locale === lang.code"
                                aria-hidden="true"
                                class="size-4.5 shrink-0 stroke-[2.75] text-primary"
                            />
                        </button>
                    </div>
                </div>

                <!-- Currency Section -->
                <div>
                    <h3 class="mb-3 text-base font-bold text-foreground">
                        {{ t('localeModal.currencyHeading') }}
                    </h3>
                    <div
                        role="radiogroup"
                        :aria-label="t('localeModal.currencyHeading')"
                        class="grid grid-cols-2 gap-3"
                    >
                        <button
                            v-for="curr in currencies"
                            :key="curr.code"
                            type="button"
                            role="radio"
                            :aria-checked="currency === curr.code"
                            :data-test="`currency-option-${curr.code}`"
                            class="flex h-12 cursor-pointer items-center justify-between rounded-xl px-3.5 text-left transition-all focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none sm:h-13 sm:px-4"
                            :class="
                                currency === curr.code
                                    ? 'border-2 border-primary bg-primary/10 text-foreground shadow-xs'
                                    : 'border border-border/70 bg-background/25 text-foreground/85 hover:border-border hover:bg-accent/50'
                            "
                            @click="selectCurrency(curr.code)"
                        >
                            <span class="flex items-center gap-3">
                                <span
                                    aria-hidden="true"
                                    class="inline-flex size-6 shrink-0 overflow-hidden rounded-full ring-1 ring-border/60"
                                >
                                    <svg
                                        v-if="curr.code === 'IDR'"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 32 32"
                                        class="size-full"
                                    >
                                        <rect
                                            width="32"
                                            height="16"
                                            fill="#E11D2E"
                                        />
                                        <rect
                                            y="16"
                                            width="32"
                                            height="16"
                                            fill="#FFFFFF"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 32 32"
                                        class="size-full"
                                    >
                                        <rect
                                            width="32"
                                            height="32"
                                            fill="#FFFFFF"
                                        />
                                        <rect
                                            y="0"
                                            width="32"
                                            height="3.2"
                                            fill="#B22234"
                                        />
                                        <rect
                                            y="6.4"
                                            width="32"
                                            height="3.2"
                                            fill="#B22234"
                                        />
                                        <rect
                                            y="12.8"
                                            width="32"
                                            height="3.2"
                                            fill="#B22234"
                                        />
                                        <rect
                                            y="19.2"
                                            width="32"
                                            height="3.2"
                                            fill="#B22234"
                                        />
                                        <rect
                                            y="25.6"
                                            width="32"
                                            height="3.2"
                                            fill="#B22234"
                                        />
                                        <rect
                                            width="15"
                                            height="16"
                                            fill="#3C3B6E"
                                        />
                                        <circle
                                            cx="4"
                                            cy="4"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="8"
                                            cy="4"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="12"
                                            cy="4"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="6"
                                            cy="8"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="10"
                                            cy="8"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="4"
                                            cy="12"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="8"
                                            cy="12"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="1.1"
                                            fill="#FFFFFF"
                                        />
                                    </svg>
                                </span>
                                <span
                                    class="text-sm font-bold tracking-wide sm:text-base"
                                >
                                    {{ curr.label }}
                                </span>
                            </span>

                            <Check
                                v-if="currency === curr.code"
                                aria-hidden="true"
                                class="size-4.5 shrink-0 stroke-[2.75] text-primary"
                            />
                        </button>
                    </div>
                </div>

                <!-- Exchange Rate Info Footer -->
                <div
                    class="rounded-xl border border-border/50 bg-background/30 px-3.5 py-2.5 text-xs text-muted-foreground"
                >
                    <p class="font-medium text-foreground/90">
                        {{
                            t('localeModal.rateInfo', {
                                rate: formatIdr(exchangeRate),
                            })
                        }}
                    </p>
                    <p v-if="isUsd" class="mt-1">
                        {{ t('localeModal.usdPaymentNote') }}
                    </p>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
