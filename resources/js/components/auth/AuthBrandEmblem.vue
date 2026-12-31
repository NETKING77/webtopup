<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    class?: HTMLAttributes['class'];
    glow?: boolean;
}

withDefaults(defineProps<Props>(), {
    glow: false,
});
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="44 28 114 146"
        fill="none"
        aria-hidden="true"
        :class="[
            $props.class,
            glow
                ? 'drop-shadow-[0_0_24px_rgba(255,255,255,0.55)] drop-shadow-[0_0_48px_rgba(255,255,255,0.22)]'
                : '',
        ]"
        v-bind="$attrs"
    >
        <!-- Left stylized G with ascending diagonal spear -->
        <path
            fill="currentColor"
            d="M114.4 36.8C83 55 58 78.5 53.5 104C50.4 121.6 62 131.8 79 130.6L86.8 137.2L99.5 91H77.8L84.2 102.2L80.4 116.2C71.2 115.8 67.6 108 69.6 97C72 84.4 80.2 73.6 92.6 67.2L102.9 78.6L114.4 36.8Z"
        />
        <!-- Right stylized G with parallel slash and descending spear -->
        <path
            fill="currentColor"
            d="M112 71C127.5 69.5 141.5 75.5 147 87H122L111.5 124.7C120.5 123 127.5 117.5 131.5 108.5L125 99.5H147.5C143 124.5 124.5 145.5 86.2 164.8L112 71Z"
        />
    </svg>
</template>
