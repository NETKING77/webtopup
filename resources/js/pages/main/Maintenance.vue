<script setup lang="ts">
import { useLocale } from '@/composables/useLocale';
import { sanitizeHtml } from '@/lib/sanitize';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const setting = page.props.setting;
const { t } = useLocale();
</script>

<template>
    <main
        class="mx-auto flex w-full flex-1 flex-col items-center justify-center px-3 py-10 text-center sm:px-4 sm:py-16 lg:max-w-7xl"
    >
        <div class="mb-6 w-full max-w-md sm:mb-8">
            <img
                v-if="setting?.maintenance_image"
                :src="setting?.maintenance_image"
                alt="Maintenance"
                width="300"
                height="300"
                decoding="async"
                class="mx-auto aspect-square h-auto w-full max-w-[240px] object-contain sm:max-w-[300px]"
            />
            <div v-else class="text-5xl text-primary sm:text-6xl">🛠️</div>
        </div>

        <h1 class="mb-4 text-2xl font-bold text-foreground sm:text-3xl">
            {{
                setting?.maintenance_title ||
                t('legal.maintenanceTitleFallback')
            }}
        </h1>

        <div
            class="prose prose-sm dark:prose-invert sm:prose-base mx-auto text-muted-foreground"
            v-html="
                sanitizeHtml(
                    setting?.maintenance_description ||
                        t('legal.maintenanceDescFallback'),
                )
            "
        ></div>
    </main>
</template>
