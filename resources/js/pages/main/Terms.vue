<script setup lang="ts">
import { terms as termsRoute } from '@/actions/App/Http/Controllers/Main/ContentController';
import { useMainLayout } from '@/composables/useMainLayout';
import { sanitizeHtml } from '@/lib/sanitize';
import MainLayout from '@/layouts/MainLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({
    layout: MainLayout,
});

useMainLayout();

const props = defineProps<{
    terms?: string;
}>();

const page = usePage();
const setting = computed(() => page.props.setting);
const content = computed(() => props.terms ?? setting.value?.terms ?? '');
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head>
            <title>Syarat & Ketentuan</title>
            <component :is="'script'" type="application/ld+json">
                {{
                    JSON.stringify({
                        '@context': 'https://schema.org',
                        '@type': 'WebPage',
                        name: 'Syarat & Ketentuan',
                        description: `Syarat & Ketentuan ${setting?.title}. Baca ketentuan penggunaan layanan kami untuk pengalaman transaksi yang aman dan nyaman.`,
                        url: termsRoute().url,
                    })
                }}
            </component>
        </Head>

        <!-- Main Content -->
        <main class="mx-auto w-full max-w-4xl flex-1 px-3 py-6 sm:px-4 sm:py-8">
            <div
                class="rounded-lg border border-border/50 bg-card p-4 sm:p-6 md:p-8"
            >
                <h1
                    class="mb-5 text-xl font-bold text-foreground sm:mb-6 sm:text-2xl md:text-3xl"
                >
                    Syarat & Ketentuan
                </h1>

                <div
                    class="prose prose-sm prose-headings:text-foreground prose-a:text-primary prose-strong:text-foreground max-w-none overflow-x-auto break-words text-muted-foreground"
                    v-html="sanitizeHtml(content)"
                />
            </div>
        </main>
    </div>
</template>
