<script setup lang="ts">
import AuthShowcasePanel from '@/components/auth/AuthShowcasePanel.vue';
import { Button } from '@/components/ui/button';
import { useLocale } from '@/composables/useLocale';
import { home } from '@/routes';
import { Link } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';

defineProps<{
    title?: string;
    description?: string;
}>();

const { t } = useLocale();
</script>

<template>
    <div class="relative grid min-h-dvh bg-background lg:grid-cols-2">
        <AuthShowcasePanel />

        <div
            class="relative flex items-center justify-center px-4 pt-16 pb-8 sm:px-8 sm:pt-20 sm:pb-12 lg:px-8 lg:py-16"
        >
            <Button
                variant="outline"
                size="icon-lg"
                class="absolute top-3 right-3 z-20 rounded-full text-muted-foreground hover:text-foreground sm:top-6 sm:right-6 lg:top-8 lg:right-8"
                as-child
            >
                <Link
                    :href="home()"
                    :aria-label="t('auth.backToHome')"
                    :title="t('auth.backToHome')"
                    data-test="auth-close-button"
                >
                    <X aria-hidden="true" class="size-5" />
                    <span class="sr-only">{{ t('auth.backToHome') }}</span>
                </Link>
            </Button>

            <div
                class="mx-auto flex w-full max-w-[380px] flex-col justify-center space-y-6 sm:w-[360px]"
            >
                <div class="flex flex-col space-y-2 text-center">
                    <h1 class="text-xl font-medium tracking-tight" v-if="title">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-muted-foreground" v-if="description">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
