<script setup lang="ts">
import facebookIcon from '@/assets/social/facebook.webp';
import instagramIcon from '@/assets/social/instagram.webp';
import whatsappIcon from '@/assets/social/whatsapp.webp';
import xIcon from '@/assets/social/x.webp';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/composables/useAppearance';
import { useDraggableChatBubble } from '@/composables/useDraggableChatBubble';
import { useLocale } from '@/composables/useLocale';
import { useMainLayoutState } from '@/composables/useMainLayout';
import { cn } from '@/lib/utils';
import { home, login, privacyPolicy, terms } from '@/routes';
import { check } from '@/routes/transaction';
import { Link, usePage } from '@inertiajs/vue3';
import { MessageCircle, Monitor, Moon, Sun } from 'lucide-vue-next';
import {
    computed,
    defineAsyncComponent,
    onMounted,
    onUnmounted,
    ref,
    watch,
} from 'vue';

const page = usePage();
const { appearance, updateAppearance } = useAppearance();
const { t } = useLocale();
const mainLayoutState = useMainLayoutState();

const footerLogo = computed(
    () =>
        page.props.setting?.footer_logo ||
        page.props.setting?.icon ||
        page.props.setting?.logo,
);

const normalizeSocialUrl = (url?: string | null): string | null => {
    const trimmed = url?.trim();

    if (!trimmed || !/^https?:\/\//i.test(trimmed)) {
        return null;
    }

    return trimmed;
};

const normalizeWhatsappHref = (value?: string | null): string | null => {
    const url = normalizeSocialUrl(value);
    if (url) {
        return url;
    }

    const digits = (value ?? '').replace(/\D+/g, '');
    if (!digits) {
        return null;
    }

    const normalizedDigits = digits.startsWith('0')
        ? `62${digits.slice(1)}`
        : digits;

    return `https://wa.me/${normalizedDigits}`;
};

const supportWhatsappHref = computed(
    () =>
        normalizeWhatsappHref(page.props.setting?.social_whatsapp) ??
        normalizeWhatsappHref(page.props.setting?.cs) ??
        normalizeWhatsappHref(page.props.setting?.phone),
);

const supportEmailHref = computed(() => {
    const email = page.props.setting?.email?.trim();

    return email ? `mailto:${email}` : null;
});

const socialLinks = computed(() => [
    {
        key: 'whatsapp',
        label: 'WhatsApp',
        icon: whatsappIcon,
        href: normalizeSocialUrl(page.props.setting?.social_whatsapp),
    },
    {
        key: 'instagram',
        label: 'Instagram',
        icon: instagramIcon,
        href: normalizeSocialUrl(page.props.setting?.social_instagram),
    },
    {
        key: 'facebook',
        label: 'Facebook',
        icon: facebookIcon,
        href: normalizeSocialUrl(page.props.setting?.social_facebook),
    },
    {
        key: 'x',
        label: 'X',
        icon: xIcon,
        href: normalizeSocialUrl(page.props.setting?.social_x),
    },
]);

const AiSupportWidget = defineAsyncComponent(
    () => import('@/components/AiSupportWidget.vue'),
);

const showSupportWidget = computed(
    () =>
        Boolean(page.props.features?.ai_support) &&
        page.component === 'main/Home',
);

const shouldLoadWidget = ref(false);
const widgetInitialOpen = ref(false);
const placeholderTriggerRef = ref<HTMLButtonElement | null>(null);
const pendingIdleWidgetLoad = ref(false);
let idleHandle: number | null = null;
let idleTimer: ReturnType<typeof setTimeout> | null = null;

const {
    isDragging: isBubbleDragging,
    bubbleStyle: placeholderBubbleStyle,
    handlePointerDown: handlePlaceholderPointerDown,
    consumeSuppressedClick: consumePlaceholderSuppressedClick,
} = useDraggableChatBubble(placeholderTriggerRef);

const triggerIdleWidgetLoad = () => {
    if (isBubbleDragging.value) {
        pendingIdleWidgetLoad.value = true;
        return;
    }

    shouldLoadWidget.value = true;
};

watch(isBubbleDragging, (dragging) => {
    if (!dragging && pendingIdleWidgetLoad.value) {
        pendingIdleWidgetLoad.value = false;
        shouldLoadWidget.value = true;
    }
});

const openSupportWidget = (event: MouseEvent) => {
    if (consumePlaceholderSuppressedClick()) {
        event.preventDefault();
        event.stopPropagation();
        return;
    }

    widgetInitialOpen.value = true;
    shouldLoadWidget.value = true;
};

onMounted(() => {
    if (!showSupportWidget.value) {
        return;
    }

    try {
        if (window.localStorage.getItem('ggstore_support_live_cs') === '1') {
            if ('requestIdleCallback' in window) {
                idleHandle = window.requestIdleCallback(() => {
                    triggerIdleWidgetLoad();
                });
            } else {
                idleTimer = setTimeout(() => {
                    triggerIdleWidgetLoad();
                }, 1500);
            }
        }
    } catch {
        // Ignore storage errors in restricted browsing modes.
    }
});

onUnmounted(() => {
    if (idleHandle !== null && 'cancelIdleCallback' in window) {
        window.cancelIdleCallback(idleHandle);
        idleHandle = null;
    }
    if (idleTimer !== null) {
        clearTimeout(idleTimer);
        idleTimer = null;
    }
});
</script>

<template>
    <div>
        <!-- Decorative Wave Divider -->
        <div class="overflow-hidden bg-transparent print:hidden">
            <svg
                aria-hidden="true"
                width="100%"
                height="100%"
                viewBox="0 120 1440 270"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg"
                class="mt-4 block h-10 w-full bg-transparent transition-colors duration-300 sm:mt-6 sm:h-14 md:mt-10 md:h-20 lg:h-24"
            >
                <path
                    d="M 0,400 C 0,400 0,200 0,200 C 40.34909359970402,243.0042668639783 80.69818719940804,286.0085337279566 135,268 C 189.30181280059196,249.9914662720434 257.5563448020718,170.97013195215192 311,159 C 364.4436551979282,147.02986804784808 403.07643359230485,202.11093846343573 452,207 C 500.92356640769515,211.88906153656427 560.137920828709,166.58611419410528 626,169 C 691.862079171291,171.41388580589472 764.3718830928599,221.54460476014305 826,248 C 887.6281169071401,274.45539523985695 938.3745467998519,277.2354667653225 985,246 C 1031.625453200148,214.7645332346775 1074.1299297077323,149.51352817856701 1122,137 C 1169.8700702922677,124.48647182143299 1223.1057343692194,164.71042052040943 1277,184 C 1330.8942656307806,203.28957947959057 1385.4471328153904,201.64478973979527 1440,200 C 1440,200 1440,400 1440,400 Z"
                    stroke="none"
                    stroke-width="0"
                    fill="currentColor"
                    fill-opacity="1"
                    class="fill-secondary transition-colors duration-300"
                />
            </svg>
        </div>

        <footer
            class="bg-secondary text-secondary-foreground print:hidden"
            aria-labelledby="footer-heading"
        >
            <h2 id="footer-heading" class="sr-only">Footer</h2>
            <div
                class="mx-auto max-w-7xl px-3 pt-10 sm:px-4 sm:pt-12 lg:px-6 lg:pb-8"
                :class="
                    mainLayoutState.hasMobileStickyBar
                        ? 'pb-40 sm:pb-36'
                        : 'pb-20 sm:pb-12 md:pb-8'
                "
            >
                <div class="lg:grid lg:grid-cols-3 lg:gap-10">
                    <!-- Company Info -->
                    <div class="space-y-5 sm:space-y-6">
                        <div class="flex items-center">
                            <img
                                v-if="footerLogo"
                                :src="footerLogo"
                                :alt="page.props.name || 'Logo Footer'"
                                width="180"
                                height="64"
                                loading="lazy"
                                decoding="async"
                                class="h-11 w-auto max-w-[180px] shrink-0 object-contain sm:h-14 sm:max-w-[220px] md:h-16 md:max-w-[260px]"
                            />
                            <span
                                v-else
                                class="text-xl font-bold text-foreground"
                            >
                                {{ page.props.name }}
                            </span>
                        </div>
                        <p class="text-sm leading-6 text-muted-foreground">
                            {{ page.props.setting.footer_description }}
                        </p>
                        <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                            <template
                                v-for="social in socialLinks"
                                :key="social.key"
                            >
                                <a
                                    v-if="social.href"
                                    :href="social.href"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    :aria-label="social.label"
                                    :title="social.label"
                                    class="inline-flex size-6 items-center justify-center rounded-full transition-transform duration-150 hover:scale-110 focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-secondary focus-visible:outline-none"
                                >
                                    <img
                                        :src="social.icon"
                                        alt=""
                                        width="24"
                                        height="24"
                                        loading="lazy"
                                        decoding="async"
                                        class="size-6 rounded-full object-contain"
                                        :class="
                                            social.key === 'x'
                                                ? 'ring-1 ring-border/70'
                                                : ''
                                        "
                                    />
                                </a>
                                <span
                                    v-else
                                    :title="social.label"
                                    aria-hidden="true"
                                    class="inline-flex size-6 items-center justify-center rounded-full"
                                >
                                    <img
                                        :src="social.icon"
                                        alt=""
                                        width="24"
                                        height="24"
                                        loading="lazy"
                                        decoding="async"
                                        class="size-6 rounded-full object-contain"
                                        :class="
                                            social.key === 'x'
                                                ? 'ring-1 ring-border/70'
                                                : ''
                                        "
                                    />
                                </span>
                            </template>
                        </div>
                    </div>

                    <!-- Navigation Columns -->
                    <div
                        class="mt-10 grid grid-cols-1 gap-7 min-[320px]:grid-cols-2 sm:grid-cols-3 sm:gap-8 lg:col-span-2 lg:mt-0"
                    >
                        <!-- Peta Situs -->
                        <div>
                            <h3
                                class="text-sm leading-6 font-semibold text-primary"
                            >
                                {{ t('footer.sitemap') }}
                            </h3>
                            <ul role="list" class="mt-5 space-y-3.5 text-sm">
                                <li>
                                    <Link
                                        :href="home().url"
                                        prefetch
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        {{ t('footer.home') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        :href="login().url"
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        {{ t('footer.login') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        :href="check().url"
                                        prefetch
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        {{ t('footer.checkTransaction') }}
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        <!-- Dukungan -->
                        <div>
                            <h3
                                class="text-sm leading-6 font-semibold text-primary"
                            >
                                {{ t('footer.support') }}
                            </h3>
                            <ul role="list" class="mt-5 space-y-3.5 text-sm">
                                <li>
                                    <a
                                        v-if="supportWhatsappHref"
                                        :href="supportWhatsappHref"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        WhatsApp
                                    </a>
                                    <span v-else class="text-muted-foreground">
                                        WhatsApp
                                    </span>
                                </li>
                                <li>
                                    <a
                                        v-if="supportEmailHref"
                                        :href="supportEmailHref"
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        Email
                                    </a>
                                    <span v-else class="text-muted-foreground">
                                        Email
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <!-- Legalitas -->
                        <div>
                            <h3
                                class="text-sm leading-6 font-semibold text-primary"
                            >
                                {{ t('footer.legal') }}
                            </h3>
                            <ul role="list" class="mt-5 space-y-3.5 text-sm">
                                <li>
                                    <Link
                                        :href="privacyPolicy().url"
                                        prefetch
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        {{ t('footer.privacyPolicy') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        :href="terms().url"
                                        prefetch
                                        class="text-secondary-foreground/85 transition-colors hover:text-primary"
                                    >
                                        {{ t('footer.terms') }}
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Copyright & Theme Switcher -->
                <div
                    class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-border/50 pt-6 sm:mt-14 sm:pt-8"
                >
                    <p class="text-xs leading-5 text-muted-foreground">
                        &copy; {{ new Date().getFullYear() }}
                        {{ page.props.name || 'GGStore.Id' }}.
                        {{ t('footer.rightsReserved') }}
                    </p>

                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                :aria-label="t('footer.changeTheme')"
                                class="relative inline-flex size-9 items-center justify-center rounded-lg border border-border/60 bg-transparent text-foreground transition-colors hover:bg-accent/75 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <Sun
                                    class="size-[1.15rem] scale-100 rotate-0 transition-all dark:scale-0 dark:-rotate-90"
                                />
                                <Moon
                                    class="absolute size-[1.15rem] scale-0 rotate-90 transition-all dark:scale-100 dark:rotate-0"
                                />
                                <span class="sr-only">{{
                                    t('footer.changeTheme')
                                }}</span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                :class="
                                    appearance === 'light'
                                        ? 'font-semibold text-primary'
                                        : ''
                                "
                                @click="updateAppearance('light')"
                            >
                                <Sun class="mr-2 size-4" />
                                <span>{{ t('header.themeLight') }}</span>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                :class="
                                    appearance === 'dark'
                                        ? 'font-semibold text-primary'
                                        : ''
                                "
                                @click="updateAppearance('dark')"
                            >
                                <Moon class="mr-2 size-4" />
                                <span>{{ t('header.themeDark') }}</span>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                :class="
                                    appearance === 'system'
                                        ? 'font-semibold text-primary'
                                        : ''
                                "
                                @click="updateAppearance('system')"
                            >
                                <Monitor class="mr-2 size-4" />
                                <span>{{ t('header.themeSystem') }}</span>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </footer>

        <template v-if="showSupportWidget">
            <AiSupportWidget
                v-if="shouldLoadWidget"
                :initial-open="widgetInitialOpen"
            />
            <button
                v-else
                ref="placeholderTriggerRef"
                type="button"
                draggable="false"
                :aria-label="t('footer.openCs')"
                :style="placeholderBubbleStyle"
                :class="
                    cn(
                        'fixed right-[max(1rem,env(safe-area-inset-right))] z-50 flex h-12 w-12 touch-none items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-[0_8px_24px_-4px_rgba(99,102,241,0.5)] transition-[scale,box-shadow] duration-150 select-none sm:right-5 sm:h-14 sm:w-14',
                        mainLayoutState.hasMobileStickyBar
                            ? 'bottom-[calc(8.75rem+env(safe-area-inset-bottom))] lg:bottom-5'
                            : 'bottom-[max(1rem,env(safe-area-inset-bottom))] sm:bottom-5',
                        isBubbleDragging
                            ? 'scale-105 cursor-grabbing shadow-[0_14px_32px_-4px_rgba(99,102,241,0.65)]'
                            : 'cursor-grab hover:scale-105',
                    )
                "
                @pointerdown="handlePlaceholderPointerDown"
                @dragstart.prevent
                @click="openSupportWidget"
            >
                <MessageCircle
                    aria-hidden="true"
                    class="pointer-events-none h-5 w-5 sm:h-6 sm:w-6"
                />
            </button>
        </template>
    </div>
</template>
