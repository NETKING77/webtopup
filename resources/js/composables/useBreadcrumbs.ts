import type { BreadcrumbItemType } from '@/types';
import { ref, toValue, watchEffect, type MaybeRefOrGetter } from 'vue';

const currentBreadcrumbs = ref<BreadcrumbItemType[]>([]);

export function useBreadcrumbs() {
    return currentBreadcrumbs;
}

export function usePageBreadcrumbs(
    items: MaybeRefOrGetter<BreadcrumbItemType[]>,
) {
    watchEffect(() => {
        currentBreadcrumbs.value = toValue(items) ?? [];
    });
}
