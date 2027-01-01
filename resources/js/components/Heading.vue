<script setup lang="ts">
interface Props {
    title: string;
    description?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="mb-4 space-y-0.5 sm:mb-6">
        <h1 class="text-lg font-semibold tracking-tight sm:text-xl">
            {{ title }}
        </h1>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </div>
</template>
