<script setup lang="ts">
import facebookIcon from '@/assets/social/facebook.webp';
import instagramIcon from '@/assets/social/instagram.webp';
import whatsappIcon from '@/assets/social/whatsapp.webp';
import xIcon from '@/assets/social/x.webp';
import { home, privacyPolicy, terms } from '@/routes';
import { check } from '@/routes/transaction';
import { Link, usePage } from '@inertiajs/vue3';
import { Mail, MessageCircle, Phone } from 'lucide-vue-next';
import {
    computed,
    defineAsyncComponent,
    onMounted,
    onUnmounted,
    ref,
} from 'vue';

const page = usePage();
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

const shouldLoadWidget = ref(false);
const widgetInitialOpen = ref(false);
let idleHandle: number | null = null;
let idleTimer: ReturnType<typeof setTimeout> | null = null;

const openSupportWidget = () => {
    widgetInitialOpen.value = true;
    shouldLoadWidget.value = true;
};

onMounted(() => {
    if (!page.props.features?.ai_support) {
        return;
    }

    try {
        if (window.localStorage.getItem('ggstore_support_live_cs') === '1') {
            if ('requestIdleCallback' in window) {
                idleHandle = window.requestIdleCallback(() => {
                    shouldLoadWidget.value = true;
                });
            } else {
                idleTimer = setTimeout(() => {
                    shouldLoadWidget.value = true;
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
        <footer class="border-t border-border/50 bg-card">
            <div class="mx-auto max-w-7xl px-4 py-12">
                <div class="grid gap-8 md:grid-cols-4">
                    <!-- Company Info -->
                    <div class="md:col-span-2">
                        <div class="mb-4 flex items-center gap-2.5">
                            <img
                                v-if="footerLogo"
                                :src="footerLogo"
                                :alt="page.props.name || 'Logo Footer'"
                                width="32"
                                height="32"
                                loading="lazy"
                                decoding="async"
                                class="h-8 w-auto max-w-[120px] shrink-0 rounded-md object-contain"
                            />
                            <h2
                                class="text-lg font-bold text-foreground"
                                :class="{ 'hidden md:block': footerLogo }"
                            >
                                {{ page.props.name }}
                            </h2>
                        </div>
                        <p class="mb-4 text-sm text-muted-foreground">
                            {{ page.props.setting.footer_description }}
                        </p>
                        <div class="flex items-center gap-3">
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
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full transition-transform duration-150 hover:scale-110 focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card focus-visible:outline-none"
                                >
                                    <img
                                        :src="social.icon"
                                        alt=""
                                        width="32"
                                        height="32"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-8 w-8 rounded-full object-contain"
                                        :class="
                                            social.key === 'x'
                                                ? 'ring-1 ring-white/15'
                                                : ''
                                        "
                                    />
                                </a>
                                <span
                                    v-else
                                    :title="social.label"
                                    aria-hidden="true"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-full"
                                >
                                    <img
                                        :src="social.icon"
                                        alt=""
                                        width="32"
                                        height="32"
                                        loading="lazy"
                                        decoding="async"
                                        class="h-8 w-8 rounded-full object-contain"
                                        :class="
                                            social.key === 'x'
                                                ? 'ring-1 ring-white/15'
                                                : ''
                                        "
                                    />
                                </span>
                            </template>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div>
                        <h3 class="mb-4 font-semibold text-foreground">
                            Tautan Cepat
                        </h3>
                        <ul class="space-y-2 text-sm">
                            <li>
                                <Link
                                    :href="home().url"
                                    prefetch
                                    class="text-muted-foreground transition-colors hover:text-primary"
                                >
                                    Beranda
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="check().url"
                                    prefetch
                                    class="text-muted-foreground transition-colors hover:text-primary"
                                >
                                    Cek Transaksi
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="privacyPolicy().url"
                                    prefetch
                                    class="text-muted-foreground transition-colors hover:text-primary"
                                >
                                    Kebijakan Privasi
                                </Link>
                            </li>
                            <li>
                                <Link
                                    :href="terms().url"
                                    prefetch
                                    class="text-muted-foreground transition-colors hover:text-primary"
                                >
                                    Syarat & Ketentuan
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <!-- Contact -->
                    <div>
                        <h3 class="mb-4 font-semibold text-foreground">
                            Kontak
                        </h3>
                        <ul class="space-y-3 text-sm">
                            <li
                                class="flex items-center gap-2 text-muted-foreground"
                            >
                                <Mail aria-hidden="true" class="h-4 w-4" />
                                <span>{{ page.props.setting.email }}</span>
                            </li>
                            <li
                                class="flex items-center gap-2 text-muted-foreground"
                            >
                                <Phone aria-hidden="true" class="h-4 w-4" />
                                <span>{{ page.props.setting.phone }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Copyright -->
                <div
                    class="mt-8 border-t border-border/30 pt-8 text-center text-sm text-muted-foreground"
                >
                    <p>
                        &copy; {{ new Date().getFullYear() }}
                        {{ page.props.name || 'GGStore.Id' }}. Hak cipta
                        dilindungi.
                    </p>
                </div>
            </div>
        </footer>
        <template v-if="page.props.features?.ai_support">
            <AiSupportWidget
                v-if="shouldLoadWidget"
                :initial-open="widgetInitialOpen"
            />
            <button
                v-else
                type="button"
                aria-label="Buka CS"
                class="fixed right-[max(1rem,env(safe-area-inset-right))] bottom-[max(1rem,env(safe-area-inset-bottom))] z-50 flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-[0_8px_24px_-4px_rgba(99,102,241,0.5)] transition-transform hover:scale-105 active:scale-95 sm:right-5 sm:bottom-5 sm:h-14 sm:w-14"
                @click="openSupportWidget"
            >
                <MessageCircle
                    aria-hidden="true"
                    class="h-5 w-5 sm:h-6 sm:w-6"
                />
            </button>
        </template>
    </div>
</template>
