<script setup lang="ts">
import MainFooter from '@/components/MainFooter.vue';
import MainHeader from '@/components/MainHeader.vue';
import { useMainLayoutState } from '@/composables/useMainLayout';

const layout = useMainLayoutState();
</script>

<template>
    <div class="flex min-h-screen flex-col overflow-x-clip bg-background">
        <MainHeader :show-search="layout.showSearch" />
        <div class="flex flex-1 flex-col">
            <slot />
        </div>
        <MainFooter />
    </div>
</template>
