<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Monitor, Moon, Sun } from 'lucide-vue-next';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Terang' },
    { value: 'dark', Icon: Moon, label: 'Gelap' },
    { value: 'system', Icon: Monitor, label: 'Sistem' },
] as const;
</script>

<template>
    <div class="inline-flex max-w-full flex-wrap gap-1 rounded-lg bg-muted p-1">
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            @click="updateAppearance(value)"
            :class="[
                'flex flex-1 items-center justify-center rounded-md px-2.5 py-1.5 transition-colors sm:flex-none sm:px-3.5',
                appearance === value
                    ? 'bg-background text-foreground shadow-xs'
                    : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
            ]"
        >
            <component :is="Icon" class="h-4 w-4 shrink-0 sm:-ml-1" />
            <span class="ml-1.5 text-xs sm:text-sm">{{ label }}</span>
        </button>
    </div>
</template>
