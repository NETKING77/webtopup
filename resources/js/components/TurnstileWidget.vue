<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

declare global {
    interface Window {
        turnstile?: {
            render: (
                container: HTMLElement,
                options: Record<string, unknown>,
            ) => string;
            reset: (widgetId?: string) => void;
            remove: (widgetId?: string) => void;
        };
    }
}

const props = withDefaults(
    defineProps<{
        modelValue?: string;
        action?: string;
        name?: string;
    }>(),
    {
        modelValue: '',
        action: 'submit',
        name: 'cf_turnstile_response',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const page = usePage();
const siteKey = computed(() => page.props.turnstile?.site_key || '');
const containerRef = ref<HTMLElement | null>(null);
const token = ref(props.modelValue || '');
const widgetId = ref<string | null>(null);
let isUnmounted = false;
let cleanupScriptListeners: (() => void) | null = null;

const loadScript = (): Promise<void> => {
    if (typeof window === 'undefined') {
        return Promise.resolve();
    }
    if (window.turnstile) {
        return Promise.resolve();
    }
    const existing = document.querySelector<HTMLScriptElement>(
        'script[data-turnstile-script="true"]',
    );
    if (existing) {
        return new Promise((resolve, reject) => {
            if (window.turnstile) {
                resolve();
                return;
            }
            const onLoad = () => {
                cleanup();
                resolve();
            };
            const onError = () => {
                cleanup();
                reject(new Error('Failed to load Turnstile'));
            };
            const cleanup = () => {
                existing.removeEventListener('load', onLoad);
                existing.removeEventListener('error', onError);
                if (cleanupScriptListeners === cleanup) {
                    cleanupScriptListeners = null;
                }
            };
            cleanupScriptListeners = cleanup;
            existing.addEventListener('load', onLoad, { once: true });
            existing.addEventListener('error', onError, { once: true });
        });
    }
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src =
            'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.defer = true;
        script.dataset.turnstileScript = 'true';
        const onLoad = () => {
            cleanup();
            resolve();
        };
        const onError = () => {
            cleanup();
            reject(new Error('Failed to load Turnstile'));
        };
        const cleanup = () => {
            script.removeEventListener('load', onLoad);
            script.removeEventListener('error', onError);
            if (cleanupScriptListeners === cleanup) {
                cleanupScriptListeners = null;
            }
        };
        cleanupScriptListeners = cleanup;
        script.addEventListener('load', onLoad, { once: true });
        script.addEventListener('error', onError, { once: true });
        document.head.appendChild(script);
    });
};

const renderWidget = async () => {
    if (isUnmounted || !siteKey.value || !containerRef.value) {
        return;
    }

    try {
        await loadScript();
        if (isUnmounted || !window.turnstile || !containerRef.value) {
            return;
        }
        const isDark = document.documentElement.classList.contains('dark');
        widgetId.value = window.turnstile.render(containerRef.value, {
            sitekey: siteKey.value,
            action: props.action,
            theme: isDark ? 'dark' : 'light',
            callback: (newToken: string) => {
                if (isUnmounted) {
                    return;
                }
                token.value = newToken;
                emit('update:modelValue', newToken);
            },
            'expired-callback': () => {
                if (isUnmounted) {
                    return;
                }
                token.value = '';
                emit('update:modelValue', '');
            },
            'error-callback': () => {
                if (isUnmounted) {
                    return;
                }
                token.value = '';
                emit('update:modelValue', '');
            },
        });
    } catch {
        if (isUnmounted) {
            return;
        }
        token.value = '';
        emit('update:modelValue', '');
    }
};

const reset = () => {
    token.value = '';
    emit('update:modelValue', '');
    if (widgetId.value && window.turnstile) {
        window.turnstile.reset(widgetId.value);
    }
};

defineExpose({ reset });

onMounted(() => {
    renderWidget();
});

onBeforeUnmount(() => {
    isUnmounted = true;
    cleanupScriptListeners?.();
    cleanupScriptListeners = null;
    if (widgetId.value && window.turnstile) {
        window.turnstile.remove(widgetId.value);
        widgetId.value = null;
    }
});
</script>

<template>
    <div v-if="siteKey" class="flex flex-col items-center">
        <div ref="containerRef"></div>
        <input type="hidden" :name="name" :value="token" />
    </div>
</template>
