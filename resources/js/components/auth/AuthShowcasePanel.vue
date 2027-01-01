<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import AuthBrandEmblem from '@/components/auth/AuthBrandEmblem.vue';
import { useLocale } from '@/composables/useLocale';
import { home } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { Headset, ShieldCheck, Zap } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const { t } = useLocale();

const name = computed(() => page.props.setting?.title || page.props.name);
const logo = computed(() => page.props.setting?.logo);
const storeDescription = computed(
    () =>
        page.props.setting?.footer_description ||
        t('auth.showcaseFallbackDesc'),
);

const highlights = computed(() => [
    { icon: Zap, label: t('auth.highlightInstant') },
    { icon: ShieldCheck, label: t('auth.highlightSecure') },
    { icon: Headset, label: t('auth.highlight247') },
]);
</script>

<template>
    <aside
        class="relative hidden flex-col justify-between overflow-x-hidden overflow-y-auto border-r border-white/10 bg-[#09090b] p-8 text-white select-none lg:sticky lg:top-0 lg:flex lg:max-h-dvh lg:min-h-dvh lg:self-start xl:p-12"
    >
        <!-- Layer 1: Dark monochrome gaming hero backdrop (desktop only to avoid wasted mobile bandwidth) -->
        <picture
            aria-hidden="true"
            class="pointer-events-none absolute inset-0"
        >
            <source
                media="(min-width: 1024px)"
                srcset="/images/auth-hero-bg.webp"
                type="image/webp"
            />
            <img
                src="data:image/gif;base64,R0lGODlhAQABAAAAACw="
                alt=""
                aria-hidden="true"
                fetchpriority="high"
                decoding="async"
                class="pointer-events-none absolute inset-0 h-full w-full scale-[1.02] object-cover object-top opacity-45 contrast-115 grayscale"
            />
        </picture>

        <!-- Layer 2: Halftone dot-matrix screen texture -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 opacity-35"
            style="
                background-image: radial-gradient(
                    rgba(255, 255, 255, 0.24) 1px,
                    transparent 1px
                );
                background-size: 6px 6px;
                mask-image: radial-gradient(
                    ellipse 82% 76% at 50% 45%,
                    black 30%,
                    transparent 96%
                );
                -webkit-mask-image: radial-gradient(
                    ellipse 82% 76% at 50% 45%,
                    black 30%,
                    transparent 96%
                );
            "
        />

        <!-- Layer 3: Radial vignette and vertical readability scrims -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0"
            style="
                background:
                    radial-gradient(
                        circle at 50% 44%,
                        transparent 16%,
                        rgba(9, 9, 11, 0.7) 72%,
                        rgba(9, 9, 11, 0.96) 100%
                    ),
                    linear-gradient(
                        to bottom,
                        rgba(9, 9, 11, 0.8) 0%,
                        transparent 24%,
                        transparent 56%,
                        rgba(9, 9, 11, 0.95) 86%,
                        #09090b 100%
                    );
            "
        />

        <!-- Top brand bar -->
        <Link
            :href="home()"
            class="relative z-20 flex w-fit items-center text-lg font-medium"
        >
            <img
                v-if="logo"
                :src="logo"
                :alt="name"
                width="120"
                height="32"
                class="mr-2 h-8 w-auto max-w-[180px] rounded-md object-contain"
            />
            <AppLogoIcon v-else class="mr-2 size-8 fill-current text-white" />
            {{ name }}
        </Link>

        <!-- Centerpiece luminous brand emblem -->
        <div
            class="relative z-20 my-auto flex flex-col items-center justify-center py-4 xl:py-6"
        >
            <div class="relative flex items-center justify-center">
                <!-- Soft ambient radial aura behind emblem -->
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute h-52 w-52 rounded-full bg-white/[0.07] blur-3xl xl:h-64 xl:w-64"
                />
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute h-32 w-32 rounded-full bg-white/[0.11] blur-2xl xl:h-36 xl:w-36"
                />

                <AuthBrandEmblem
                    glow
                    class="relative h-44 w-44 text-white xl:h-56 xl:w-56 2xl:h-64 2xl:w-64"
                />
            </div>
        </div>

        <!-- Bottom identity & factual trust strip -->
        <div class="relative z-20 max-w-md space-y-5">
            <div class="space-y-2">
                <h2
                    class="text-2xl leading-snug font-semibold tracking-tight text-white"
                >
                    {{ t('auth.showcaseHeadline') }}
                </h2>
                <p class="text-sm leading-relaxed text-zinc-400">
                    {{ storeDescription }}
                </p>
            </div>

            <div
                class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-white/10 pt-4 text-xs font-medium text-zinc-300"
            >
                <div
                    v-for="item in highlights"
                    :key="item.label"
                    class="flex items-center gap-2"
                >
                    <component
                        :is="item.icon"
                        class="h-3.5 w-3.5 text-zinc-200"
                    />
                    <span>{{ item.label }}</span>
                </div>
            </div>
        </div>
    </aside>
</template>
