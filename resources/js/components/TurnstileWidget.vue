<script lang="ts">
const TURNSTILE_CALLBACK = '__ggstoreTurnstileOnLoad';
const TURNSTILE_SCRIPT_URL = `https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=${TURNSTILE_CALLBACK}`;
const SCRIPT_LOAD_TIMEOUT_MS = 12000;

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
        __ggstoreTurnstileOnLoad?: () => void;
    }
}

let turnstileReady = false;
let scriptLoadPromise: Promise<void> | null = null;

const loadTurnstileScript = (forceReload = false): Promise<void> => {
    if (typeof window === 'undefined') {
        return Promise.resolve();
    }

    if (!forceReload && turnstileReady && window.turnstile?.render) {
        return Promise.resolve();
    }

    if (!forceReload && scriptLoadPromise) {
        return scriptLoadPromise;
    }

    if (!forceReload && window.turnstile?.render) {
        turnstileReady = true;
        return Promise.resolve();
    }

    turnstileReady = false;
    scriptLoadPromise = null;

    // Remove any dead/stale script tag so retries and SPA navigations never deadlock.
    document
        .querySelectorAll('script[data-turnstile-script="true"]')
        .forEach((node) => node.remove());

    scriptLoadPromise = new Promise<void>((resolve, reject) => {
        const script = document.createElement('script');
        let settled = false;
        let fallbackTimer: number | null = null;

        const cleanup = () => {
            window.clearTimeout(timeoutId);
            if (fallbackTimer !== null) {
                window.clearTimeout(fallbackTimer);
                fallbackTimer = null;
            }
            script.removeEventListener('load', onScriptLoad);
            script.removeEventListener('error', onScriptError);
            if (window[TURNSTILE_CALLBACK] === onTurnstileReady) {
                delete window[TURNSTILE_CALLBACK];
            }
        };

        const finishSuccess = () => {
            if (settled) {
                return;
            }
            settled = true;
            cleanup();
            turnstileReady = true;
            resolve();
        };

        const finishError = (error: Error) => {
            if (settled) {
                return;
            }
            settled = true;
            cleanup();
            turnstileReady = false;
            scriptLoadPromise = null;
            script.remove();
            reject(error);
        };

        const onTurnstileReady = () => {
            if (window.turnstile?.render) {
                finishSuccess();
            } else {
                finishError(new Error('Turnstile loaded without render API'));
            }
        };

        const onScriptLoad = () => {
            if (settled) {
                return;
            }
            fallbackTimer = window.setTimeout(() => {
                if (settled) {
                    return;
                }
                if (window.turnstile?.render) {
                    finishSuccess();
                } else {
                    finishError(
                        new Error(
                            'Turnstile API unavailable after script load',
                        ),
                    );
                }
            }, 1500);
        };

        const onScriptError = () => {
            finishError(new Error('Failed to load Turnstile script'));
        };

        const timeoutId = window.setTimeout(() => {
            finishError(new Error('Timed out loading Turnstile script'));
        }, SCRIPT_LOAD_TIMEOUT_MS);

        window[TURNSTILE_CALLBACK] = onTurnstileReady;
        script.src = forceReload
            ? `${TURNSTILE_SCRIPT_URL}&_retry=${Date.now()}`
            : TURNSTILE_SCRIPT_URL;
        script.async = true;
        script.defer = true;
        script.dataset.turnstileScript = 'true';
        script.addEventListener('load', onScriptLoad, { once: true });
        script.addEventListener('error', onScriptError, { once: true });
        document.head.appendChild(script);
    });

    return scriptLoadPromise;
};
</script>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';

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
const status = ref<'loading' | 'ready' | 'verified' | 'error'>('loading');
const errorMessage = ref('');

let isUnmounted = false;
let renderSequence = 0;
let retryTimer: number | null = null;

const clearRetryTimer = () => {
    if (retryTimer !== null) {
        window.clearTimeout(retryTimer);
        retryTimer = null;
    }
};

const removeExistingWidget = () => {
    if (widgetId.value && window.turnstile) {
        try {
            window.turnstile.remove(widgetId.value);
        } catch {
            // Ignore errors if Turnstile already detached this widget instance.
        }
    }
    widgetId.value = null;
    if (containerRef.value) {
        containerRef.value.innerHTML = '';
    }
};

const setToken = (value: string) => {
    token.value = value;
    emit('update:modelValue', value);
};

const renderWidget = async (forceReload = false, attempt = 0) => {
    if (isUnmounted || !siteKey.value || !containerRef.value) {
        return;
    }

    clearRetryTimer();
    const seq = ++renderSequence;
    removeExistingWidget();
    setToken('');
    status.value = 'loading';
    errorMessage.value = '';

    try {
        await loadTurnstileScript(forceReload);
        if (
            isUnmounted ||
            seq !== renderSequence ||
            !window.turnstile?.render ||
            !containerRef.value
        ) {
            return;
        }

        const isDark = document.documentElement.classList.contains('dark');
        const availableWidth =
            containerRef.value.parentElement?.clientWidth || window.innerWidth;
        const size = availableWidth < 300 ? 'compact' : 'normal';
        const renderedId = window.turnstile.render(containerRef.value, {
            sitekey: siteKey.value,
            action: props.action,
            theme: isDark ? 'dark' : 'light',
            size,
            appearance: 'always',
            retry: 'auto',
            'retry-interval': 3000,
            'refresh-expired': 'auto',
            'refresh-timeout': 'auto',
            'response-field': false,
            callback: (newToken: string) => {
                if (isUnmounted || seq !== renderSequence) {
                    return;
                }
                errorMessage.value = '';
                status.value = 'verified';
                setToken(newToken);
            },
            'expired-callback': () => {
                if (isUnmounted || seq !== renderSequence) {
                    return;
                }
                status.value = 'ready';
                setToken('');
            },
            'timeout-callback': () => {
                if (isUnmounted || seq !== renderSequence) {
                    return;
                }
                status.value = 'error';
                errorMessage.value =
                    'Verifikasi keamanan kedaluwarsa. Silakan muat ulang.';
                setToken('');
            },
            'error-callback': () => {
                if (isUnmounted || seq !== renderSequence) {
                    return;
                }
                status.value = 'error';
                errorMessage.value =
                    'Gagal memuat verifikasi keamanan. Silakan muat ulang.';
                setToken('');
            },
        });

        if (!renderedId) {
            throw new Error('Turnstile did not return a widget ID');
        }

        widgetId.value = renderedId;
        status.value = 'ready';
    } catch {
        if (isUnmounted || seq !== renderSequence) {
            return;
        }

        if (attempt < 1) {
            retryTimer = window.setTimeout(() => {
                if (!isUnmounted && seq === renderSequence) {
                    void renderWidget(true, attempt + 1);
                }
            }, 1000);
            return;
        }

        status.value = 'error';
        errorMessage.value =
            'Verifikasi keamanan gagal dimuat. Periksa koneksi atau nonaktifkan adblocker, lalu muat ulang.';
        setToken('');
    }
};

const retry = () => {
    void renderWidget(true, 1);
};

const reset = () => {
    setToken('');
    if (widgetId.value && window.turnstile) {
        try {
            status.value = 'ready';
            errorMessage.value = '';
            window.turnstile.reset(widgetId.value);
            return;
        } catch {
            // Fall through to full re-render if existing widget instance is stale.
        }
    }
    void renderWidget(true, 0);
};

defineExpose({ reset, retry });

onMounted(() => {
    if (siteKey.value) {
        void renderWidget();
    }
});

watch(siteKey, async (newKey, oldKey) => {
    if (newKey && newKey !== oldKey) {
        await nextTick();
        void renderWidget();
    }
});

onBeforeUnmount(() => {
    isUnmounted = true;
    clearRetryTimer();
    removeExistingWidget();
});
</script>

<template>
    <div v-if="siteKey" class="flex flex-col items-center gap-2">
        <div
            class="relative flex min-h-[65px] w-full max-w-full items-center justify-center overflow-x-auto"
        >
            <div
                v-if="status === 'loading'"
                class="pointer-events-none absolute inset-0 flex items-center justify-center gap-2 text-xs text-muted-foreground"
                role="status"
                aria-live="polite"
            >
                <span
                    class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"
                    aria-hidden="true"
                />
                <span>Memuat verifikasi keamanan...</span>
            </div>
            <div ref="containerRef"></div>
        </div>
        <div
            v-if="errorMessage"
            class="flex flex-wrap items-center justify-center gap-2 text-center text-xs text-destructive"
        >
            <span>{{ errorMessage }}</span>
            <button
                type="button"
                class="font-medium underline underline-offset-2 hover:opacity-80"
                @click="retry"
            >
                Muat ulang
            </button>
        </div>
        <input type="hidden" :name="name" :value="token" />
    </div>
</template>
