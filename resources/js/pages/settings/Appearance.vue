<script setup lang="ts">
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/appearance';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Pengaturan Tampilan',
        href: edit().url,
    },
];

defineOptions({ layout: AppLayout });
usePageBreadcrumbs(breadcrumbItems);
</script>

<template>
    <div>
        <Head title="Pengaturan Tampilan" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Pengaturan Tampilan"
                    description="Perbarui pengaturan tampilan akun Anda"
                />
                <AppearanceTabs />
            </div>
        </SettingsLayout>
    </div>
</template>
