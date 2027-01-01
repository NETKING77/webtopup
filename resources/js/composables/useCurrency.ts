import type { Locale } from '@/i18n';
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

export type Currency = 'IDR' | 'USD';

const COOKIE_MAX_AGE = 365 * 24 * 60 * 60;
const MANUAL_CURRENCY_KEY = 'currency_manual';

const setCookie = (name: string, value: string) => {
    if (typeof document === 'undefined') {
        return;
    }

    document.cookie = `${name}=${value};path=/;max-age=${COOKIE_MAX_AGE};SameSite=Lax`;
};

const readCookie = (name: string): string | null => {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie
        .split('; ')
        .find((row) => row.startsWith(`${name}=`));

    return match
        ? decodeURIComponent(match.split('=').slice(1).join('='))
        : null;
};

const normalizeCurrency = (value?: string | null): Currency | null => {
    const normalized = value?.toUpperCase().trim();
    if (normalized === 'IDR' || normalized === 'USD') {
        return normalized;
    }

    return null;
};

const currency = ref<Currency>('IDR');
let initialized = false;

export function initializeCurrency(serverCurrency?: string | null): Currency {
    if (typeof window === 'undefined') {
        const resolved = normalizeCurrency(serverCurrency) ?? 'IDR';
        currency.value = resolved;
        return resolved;
    }

    const cookieCurrency = normalizeCurrency(readCookie('currency'));
    const storedCurrency = normalizeCurrency(
        window.localStorage.getItem('currency'),
    );
    const resolved =
        cookieCurrency ??
        storedCurrency ??
        normalizeCurrency(serverCurrency) ??
        'IDR';

    currency.value = resolved;
    initialized = true;

    if (!cookieCurrency) {
        setCookie('currency', resolved);
    }
    if (!storedCurrency) {
        window.localStorage.setItem('currency', resolved);
    }

    return resolved;
}

export function setCurrency(
    next: Currency,
    options?: { manual?: boolean },
): void {
    const isManual = options?.manual ?? true;
    currency.value = next;
    initialized = true;

    if (typeof window !== 'undefined') {
        window.localStorage.setItem('currency', next);
        setCookie('currency', next);
        if (isManual) {
            window.localStorage.setItem(MANUAL_CURRENCY_KEY, '1');
        }
    }
}

export function syncDefaultCurrencyForLocale(nextLocale: Locale): void {
    if (typeof window !== 'undefined') {
        if (window.localStorage.getItem(MANUAL_CURRENCY_KEY) === '1') {
            return;
        }
    }

    setCurrency(nextLocale === 'en' ? 'USD' : 'IDR', { manual: false });
}

export function formatIdrAmount(
    amount: number | string | null | undefined,
): string {
    const numeric = Number(amount ?? 0);
    const safe = Number.isFinite(numeric) ? Math.round(numeric) : 0;

    return `Rp ${new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(Math.abs(safe))}`;
}

export function useCurrency() {
    const page = usePage();
    const serverPageCurrency = normalizeCurrency(page.props?.currency);

    if (typeof window !== 'undefined' && !initialized) {
        initializeCurrency(serverPageCurrency);
    }

    const exchangeRate = computed<number>(() => {
        const rate = page.props.exchange_rate?.usd_to_idr;

        return typeof rate === 'number' && Number.isFinite(rate) && rate > 0
            ? rate
            : 16000;
    });

    const currentCurrency = computed<Currency>(() =>
        typeof window === 'undefined'
            ? (serverPageCurrency ?? 'IDR')
            : currency.value,
    );
    const isUsd = computed(() => currentCurrency.value === 'USD');

    const formatIdr = (amount: number | string | null | undefined): string => {
        const numeric = Number(amount ?? 0);
        const safe = Number.isFinite(numeric) ? numeric : 0;
        const prefix = safe < 0 ? '-' : '';

        return `${prefix}${formatIdrAmount(safe)}`;
    };

    const formatPrice = (
        amountIdr: number | string | null | undefined,
        options?: { showPlus?: boolean },
    ): string => {
        const numeric = Number(amountIdr ?? 0);
        const safe = Number.isFinite(numeric) ? numeric : 0;
        const isNegative = safe < 0;
        const absVal = Math.abs(safe);
        const sign = isNegative
            ? '-'
            : options?.showPlus && absVal > 0
              ? '+'
              : '';

        if (currentCurrency.value === 'USD') {
            const converted = absVal / exchangeRate.value;
            const formatted = new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: 'USD',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(converted);

            return `${sign}${formatted}`;
        }

        return `${sign}${formatIdrAmount(absVal)}`;
    };

    return {
        currency: currentCurrency,
        isUsd,
        exchangeRate,
        setCurrency,
        formatPrice,
        formatIdr,
    };
}
