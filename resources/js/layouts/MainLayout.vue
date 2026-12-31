<script setup lang="ts">
import MainFooter from '@/components/MainFooter.vue';
import MainHeader from '@/components/MainHeader.vue';
import { useMainLayoutState } from '@/composables/useMainLayout';

const layout = useMainLayoutState();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <MainHeader
            :show-search="layout.showSearch"
            :show-back-button="layout.showBackButton"
        />
        <div class="flex flex-1 flex-col">
            <slot />
        </div>
        <MainFooter />
    </div>
</template>
