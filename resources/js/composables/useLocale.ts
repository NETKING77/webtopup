import { resolveTranslation, type Locale, type TranslationKey } from '@/i18n';
import { usePage } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import { computed, ref } from 'vue';

const COOKIE_MAX_AGE = 365 * 24 * 60 * 60;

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

const normalizeLocale = (value?: string | null): Locale | null => {
    const normalized = value?.toLowerCase().trim();
    if (normalized === 'id' || normalized === 'en') {
        return normalized;
    }

    return null;
};

const locale = ref<Locale>('id');
let initialized = false;

const applyLocaleSideEffects = (next: Locale) => {
    dayjs.locale(next);

    if (typeof document !== 'undefined') {
        document.documentElement.lang = next;
    }
};

export function initializeLocale(serverLocale?: string | null): Locale {
    if (typeof window === 'undefined') {
        const resolved = normalizeLocale(serverLocale) ?? 'id';
        locale.value = resolved;
        dayjs.locale(resolved);
        return resolved;
    }

    const cookieLocale = normalizeLocale(readCookie('locale'));
    const storedLocale = normalizeLocale(window.localStorage.getItem('locale'));
    const resolved =
        cookieLocale ?? storedLocale ?? normalizeLocale(serverLocale) ?? 'id';

    locale.value = resolved;
    initialized = true;
    applyLocaleSideEffects(resolved);

    // Keep cookie and localStorage in sync if one was missing
    if (!cookieLocale) {
        setCookie('locale', resolved);
    }
    if (!storedLocale) {
        window.localStorage.setItem('locale', resolved);
    }

    return resolved;
}

export function setLocale(next: Locale): void {
    locale.value = next;
    initialized = true;

    if (typeof window !== 'undefined') {
        window.localStorage.setItem('locale', next);
        setCookie('locale', next);
    }

    applyLocaleSideEffects(next);
}

export function useLocale() {
    let serverPageLocale: Locale | null = null;
    try {
        serverPageLocale = normalizeLocale(usePage().props?.locale);
    } catch {
        serverPageLocale = null;
    }

    if (typeof window !== 'undefined' && !initialized) {
        initializeLocale(serverPageLocale);
    }

    const currentLocale = computed<Locale>(() =>
        typeof window === 'undefined'
            ? (serverPageLocale ?? 'id')
            : locale.value,
    );

    const t = (
        key: TranslationKey,
        params?: Record<string, string | number>,
    ): string => resolveTranslation(currentLocale.value, key, params);

    const numberLocale = computed(() =>
        currentLocale.value === 'en' ? 'en-US' : 'id-ID',
    );

    return {
        locale: currentLocale,
        numberLocale,
        setLocale,
        t,
    };
}
