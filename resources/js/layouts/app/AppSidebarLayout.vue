<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { useBreadcrumbs } from '@/composables/useBreadcrumbs';
import type { BreadcrumbItemType } from '@/types';
import { computed } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const sharedBreadcrumbs = useBreadcrumbs();
const activeBreadcrumbs = computed(() =>
    props.breadcrumbs && props.breadcrumbs.length > 0
        ? props.breadcrumbs
        : sharedBreadcrumbs.value,
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="activeBreadcrumbs" />
            <div class="mx-auto w-full max-w-[1600px] p-3 sm:p-4 lg:p-6">
                <slot />
            </div>
        </AppContent>
    </AppShell>
</template>
