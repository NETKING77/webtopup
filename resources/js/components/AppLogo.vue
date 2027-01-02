<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();

const name = computed(() => (page.props.setting?.cms_title ?? '').trim());
const icon = computed(() => page.props.setting?.icon);
const logo = computed(() => page.props.setting?.logo);
</script>

<template>
    <div
        :class="
            icon
                ? 'flex aspect-square size-8 shrink-0 items-center justify-center overflow-hidden rounded-md text-sidebar-primary-foreground'
                : logo
                  ? 'flex h-8 shrink-0 items-center justify-center rounded-md text-sidebar-primary-foreground'
                  : 'flex aspect-square size-8 items-center justify-center rounded-md text-sidebar-primary-foreground'
        "
    >
        <img
            v-if="icon"
            :src="icon"
            :alt="name || 'Logo'"
            class="size-8 rounded-md object-cover"
        />
        <img
            v-else-if="logo"
            :src="logo"
            :alt="name || 'Logo'"
            class="h-8 w-auto max-w-[140px] rounded-md object-contain group-data-[collapsible=icon]:w-8"
        />
        <div
            v-else
            class="flex size-8 items-center justify-center rounded-md bg-sidebar-primary"
        >
            <AppLogoIcon
                class="size-5 fill-current text-white dark:text-black"
            />
        </div>
    </div>
    <div v-if="name" class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">
            {{ name }}
        </span>
    </div>
</template>
