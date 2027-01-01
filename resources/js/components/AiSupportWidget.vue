<script setup lang="ts">
import { useDraggableChatBubble } from '@/composables/useDraggableChatBubble';
import { useLocale } from '@/composables/useLocale';
import { useMainLayoutState } from '@/composables/useMainLayout';
import { cn } from '@/lib/utils';
import {
    chat as aiSupportChat,
    escalate as aiSupportEscalate,
    reset as aiSupportReset,
    session as aiSupportSession,
} from '@/routes/ai-support';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Headphones,
    MessageCircle,
    RotateCcw,
    Send,
    Sparkles,
    X,
} from 'lucide-vue-next';
import {
    computed,
    nextTick,
    onMounted,
    onUnmounted,
    ref,
    watch,
    type CSSProperties,
} from 'vue';

type ConversationStatus = 'ai' | 'waiting_cs' | 'cs_active' | 'closed';
type SenderType = 'customer' | 'template' | 'ai' | 'admin' | 'system';

interface SupportMessageItem {
    id: number;
    sender_type: SenderType;
    role: 'user' | 'model';
    sender_name?: string | null;
    text: string;
    created_at?: string | null;
}

interface SupportConversation {
    id: number;
    status: ConversationStatus;
    status_label: string;
    is_human_handled: boolean;
    assigned_admin_name: string | null;
    unread_for_customer: number;
}

const props = withDefaults(
    defineProps<{
        initialOpen?: boolean;
    }>(),
    {
        initialOpen: false,
    },
);

const page = usePage();
const { t } = useLocale();
const isEnabled = computed(() => Boolean(page.props.features?.ai_support));
const storeName = computed(() => page.props.setting?.title || 'GGStore.Id');

const isOpen = ref(props.initialOpen);
const input = ref('');
const isSending = ref(false);
const isEscalating = ref(false);
const csOfferMessageId = ref<number | null>(null);
const scrollContainer = ref<HTMLElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);
const mainLayoutState = useMainLayoutState();
const triggerRef = ref<HTMLButtonElement | null>(null);
const conversation = ref<SupportConversation | null>(null);
const messages = ref<SupportMessageItem[]>([]);
const unreadCount = ref(0);

const {
    isDragging: isBubbleDragging,
    bubbleStyle,
    anchoredWindowStyle,
    handlePointerDown: handleTriggerPointerDown,
    consumeSuppressedClick: consumeTriggerSuppressedClick,
    syncPositionToViewport,
} = useDraggableChatBubble(triggerRef);

const handleTriggerClick = (event: MouseEvent) => {
    if (consumeTriggerSuppressedClick()) {
        event.preventDefault();
        event.stopPropagation();
        return;
    }

    isOpen.value = !isOpen.value;
};

let tempIdCounter = -1;
let pollTimer: ReturnType<typeof setInterval> | null = null;
let isPolling = false;
let isUnmounted = false;
let sessionAbortController: AbortController | null = null;

const welcomeMessage = computed<SupportMessageItem>(() => ({
    id: 0,
    sender_type: 'ai',
    role: 'model',
    sender_name: t('aiSupport.assistantName'),
    text: t('aiSupport.welcomeMessage', { store: storeName.value }),
}));

const displayedMessages = computed<SupportMessageItem[]>(() => [
    welcomeMessage.value,
    ...messages.value,
]);

const conversationStatus = computed<ConversationStatus>(
    () => conversation.value?.status ?? 'ai',
);

const headerSubtitle = computed(() => {
    if (conversationStatus.value === 'waiting_cs') {
        return t('aiSupport.waitingCsSubtitle');
    }
    if (conversationStatus.value === 'cs_active') {
        return conversation.value?.assigned_admin_name
            ? `${t('aiSupport.csOnline')} • ${conversation.value.assigned_admin_name}`
            : t('aiSupport.csOnline');
    }
    if (conversationStatus.value === 'closed') {
        return t('aiSupport.sessionEnded');
    }
    return t('aiSupport.active247');
});

const inputPlaceholder = computed(() => {
    if (
        conversationStatus.value === 'waiting_cs' ||
        conversationStatus.value === 'cs_active'
    ) {
        return t('aiSupport.placeholderCs');
    }
    if (conversationStatus.value === 'closed') {
        return t('aiSupport.placeholderClosed');
    }
    return t('aiSupport.placeholderAi');
});

const quickPrompts = computed(() => [
    t('aiSupport.quickPrompt1'),
    t('aiSupport.quickPrompt2'),
    t('aiSupport.quickPrompt3'),
]);

const remainingQuickPrompts = computed(() => {
    if (conversationStatus.value !== 'ai') {
        return [];
    }

    const asked = new Set(
        messages.value
            .filter((msg) => msg.sender_type === 'customer')
            .map((msg) => msg.text.trim().toLowerCase()),
    );

    return quickPrompts.value.filter(
        (prompt) => !asked.has(prompt.trim().toLowerCase()),
    );
});

const lastPersistedMessageId = computed(() => {
    let maxId = 0;
    for (const msg of messages.value) {
        if (msg.id > maxId) {
            maxId = msg.id;
        }
    }
    return maxId;
});

const escapeHtml = (value: string): string =>
    value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const formatMessageHtml = (text: string): string =>
    escapeHtml(text)
        .replace(
            /\*\*(.+?)\*\*/g,
            '<strong class="font-semibold text-white">$1</strong>',
        )
        .replace(
            /`([^`]+)`/g,
            '<code class="rounded bg-white/10 px-1 py-0.5 font-mono text-xs break-all text-indigo-200">$1</code>',
        )
        .replace(/\n/g, '<br />');

const scrollToBottom = async (smooth = true) => {
    await nextTick();
    if (scrollContainer.value) {
        scrollContainer.value.scrollTo({
            top: scrollContainer.value.scrollHeight,
            behavior: smooth ? 'smooth' : 'auto',
        });
    }
};

const mergeMessages = (
    incoming: SupportMessageItem[],
    replaceTempId?: number,
): boolean => {
    if (replaceTempId !== undefined) {
        messages.value = messages.value.filter((m) => m.id !== replaceTempId);
    }

    const existingIds = new Set(messages.value.map((m) => m.id));
    let added = false;

    for (const msg of incoming) {
        if (!existingIds.has(msg.id)) {
            messages.value.push(msg);
            existingIds.add(msg.id);
            added = true;
        }
    }

    return added;
};

const fetchSession = async (incremental = false) => {
    if (isUnmounted || !isEnabled.value || isPolling) {
        return;
    }

    isPolling = true;
    const controller = new AbortController();
    sessionAbortController = controller;
    try {
        const query: Record<string, string | number> = {};
        if (incremental && lastPersistedMessageId.value > 0) {
            query.after_id = lastPersistedMessageId.value;
        }
        if (isOpen.value) {
            query.mark_read = 1;
        }

        const response = await axios.get(aiSupportSession.url({ query }), {
            signal: controller.signal,
        });
        if (isUnmounted || controller.signal.aborted) {
            return;
        }
        const nextConversation: SupportConversation | null =
            response.data?.conversation ?? null;
        const incomingMessages: SupportMessageItem[] =
            response.data?.messages ?? [];

        conversation.value = nextConversation;
        unreadCount.value = isOpen.value
            ? 0
            : (nextConversation?.unread_for_customer ?? 0);

        if (!nextConversation) {
            messages.value = [];
            csOfferMessageId.value = null;
        } else if (!incremental) {
            messages.value = incomingMessages;
            if (
                response.data?.offer_cs &&
                nextConversation.status === 'ai' &&
                incomingMessages.length > 0
            ) {
                csOfferMessageId.value =
                    incomingMessages[incomingMessages.length - 1].id;
            } else if (nextConversation.status !== 'ai') {
                csOfferMessageId.value = null;
            }
            if (isOpen.value) {
                await scrollToBottom(false);
            }
        } else if (incomingMessages.length > 0) {
            const added = mergeMessages(incomingMessages);
            if (nextConversation.status !== 'ai') {
                csOfferMessageId.value = null;
            }
            if (added && isOpen.value) {
                await scrollToBottom(true);
            }
        }
    } catch {
        // Ignore transient polling failures.
    } finally {
        isPolling = false;
        if (sessionAbortController === controller) {
            sessionAbortController = null;
        }
    }
};

const stopPolling = () => {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const SUPPORT_ACTIVE_HINT_KEY = 'ggstore_support_live_cs';

const setLiveCsHint = (active: boolean) => {
    try {
        if (active) {
            window.localStorage.setItem(SUPPORT_ACTIVE_HINT_KEY, '1');
        } else {
            window.localStorage.removeItem(SUPPORT_ACTIVE_HINT_KEY);
        }
    } catch {
        // Ignore storage errors in restricted browsing modes.
    }
};

const hasLiveCsHint = (): boolean => {
    try {
        return window.localStorage.getItem(SUPPORT_ACTIVE_HINT_KEY) === '1';
    } catch {
        return false;
    }
};

const syncPolling = () => {
    stopPolling();

    const isLiveCs =
        conversationStatus.value === 'waiting_cs' ||
        conversationStatus.value === 'cs_active';

    setLiveCsHint(isLiveCs);

    if (isUnmounted || !isEnabled.value || !isLiveCs || document.hidden) {
        return;
    }

    const intervalMs = isOpen.value ? 5000 : 15000;
    pollTimer = setInterval(() => {
        if (!isUnmounted && !document.hidden) {
            void fetchSession(true);
        }
    }, intervalMs);
};

const sendMessage = async (textOverride?: string) => {
    const text = (textOverride ?? input.value).trim();
    if (!text || isSending.value || isEscalating.value) {
        return;
    }

    if (conversationStatus.value === 'closed') {
        messages.value = [];
        conversation.value = null;
    }

    const historyPayload = displayedMessages.value.slice(-8).map((msg) => ({
        role: msg.role,
        text: msg.text,
    }));

    const tempId = tempIdCounter--;
    messages.value.push({
        id: tempId,
        sender_type: 'customer',
        role: 'user',
        text,
    });

    if (!textOverride) {
        input.value = '';
    }

    isSending.value = true;
    csOfferMessageId.value = null;
    await scrollToBottom(true);

    try {
        const response = await axios.post(aiSupportChat.url(), {
            message: text,
            history: historyPayload,
        });
        if (isUnmounted) {
            return;
        }

        if (response.data?.conversation) {
            conversation.value = response.data.conversation;
        }

        const returnedMessages: SupportMessageItem[] =
            response.data?.messages ?? [];
        if (returnedMessages.length > 0) {
            mergeMessages(returnedMessages, tempId);
        } else if (response.data?.reply) {
            messages.value.push({
                id: tempIdCounter--,
                sender_type: 'ai',
                role: 'model',
                text: response.data.reply,
            });
        }

        if (
            response.data?.offer_cs &&
            conversationStatus.value === 'ai' &&
            messages.value.length > 0
        ) {
            csOfferMessageId.value =
                messages.value[messages.value.length - 1].id;
        }
    } catch (error: unknown) {
        const fallbackReply = axios.isAxiosError(error)
            ? error.response?.data?.reply
            : undefined;

        if (axios.isAxiosError(error) && error.response?.data?.conversation) {
            conversation.value = error.response.data.conversation;
        }

        if (
            axios.isAxiosError(error) &&
            Array.isArray(error.response?.data?.messages) &&
            error.response.data.messages.length > 0
        ) {
            mergeMessages(error.response.data.messages, tempId);
        }

        const errorMsgId = tempIdCounter--;
        messages.value.push({
            id: errorMsgId,
            sender_type: 'ai',
            role: 'model',
            text: fallbackReply || t('aiSupport.busyFallback'),
        });

        if (conversationStatus.value === 'ai') {
            csOfferMessageId.value = errorMsgId;
        }
    } finally {
        isSending.value = false;
        if (!isUnmounted) {
            syncPolling();
            await scrollToBottom(true);
        }
    }
};

const connectToCs = async () => {
    if (isEscalating.value || isSending.value) {
        return;
    }

    if (
        conversationStatus.value === 'waiting_cs' ||
        conversationStatus.value === 'cs_active'
    ) {
        return;
    }

    if (conversationStatus.value === 'closed') {
        messages.value = [];
        conversation.value = null;
    }

    isEscalating.value = true;
    csOfferMessageId.value = null;
    await scrollToBottom(true);

    try {
        const response = await axios.post(aiSupportEscalate.url(), {});
        if (isUnmounted) {
            return;
        }

        if (response.data?.conversation) {
            conversation.value = response.data.conversation;
        }

        const returnedMessages: SupportMessageItem[] =
            response.data?.messages ?? [];
        if (returnedMessages.length > 0) {
            mergeMessages(returnedMessages);
        }
    } catch {
        messages.value.push({
            id: tempIdCounter--,
            sender_type: 'system',
            role: 'model',
            text: t('aiSupport.connectFailed'),
        });
    } finally {
        isEscalating.value = false;
        if (!isUnmounted) {
            syncPolling();
            await scrollToBottom(true);
        }
    }
};

const startNewChat = async () => {
    try {
        await axios.post(aiSupportReset.url());
    } catch {
        // Continue clearing local state.
    }

    if (isUnmounted) {
        return;
    }

    conversation.value = null;
    messages.value = [];
    unreadCount.value = 0;
    csOfferMessageId.value = null;
    syncPolling();
    await scrollToBottom(false);
};

const mobileViewportStyle = ref<Record<string, string>>({});
const isCompactViewport = ref(false);

const chatWindowStyle = computed<CSSProperties>(() => {
    if (isCompactViewport.value) {
        return mobileViewportStyle.value;
    }

    return anchoredWindowStyle.value;
});

let hasLockedBodyScroll = false;
let previousBodyOverflow = '';
let lastVisualViewportHeight = 0;

const setMobileViewportStyle = (next: Record<string, string>) => {
    const current = mobileViewportStyle.value;
    if (
        current.top === next.top &&
        current.height === next.height &&
        current.bottom === next.bottom
    ) {
        return;
    }

    mobileViewportStyle.value = next;
};

const lockBodyScroll = () => {
    if (typeof document === 'undefined' || hasLockedBodyScroll) {
        return;
    }

    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    hasLockedBodyScroll = true;
};

const unlockBodyScroll = () => {
    if (typeof document === 'undefined' || !hasLockedBodyScroll) {
        return;
    }

    document.body.style.overflow = previousBodyOverflow;
    hasLockedBodyScroll = false;
};

const syncViewportLayout = () => {
    if (typeof window === 'undefined') {
        return;
    }

    const compact = window.matchMedia(
        '(max-width: 639px), (max-height: 500px)',
    ).matches;
    isCompactViewport.value = compact;

    if (!isOpen.value || !compact) {
        setMobileViewportStyle({});
        lastVisualViewportHeight = 0;
        unlockBodyScroll();
        return;
    }

    lockBodyScroll();

    const vv = window.visualViewport;
    if (!vv || vv.scale > 1.05) {
        setMobileViewportStyle({});
        return;
    }

    const keyboardShrank =
        lastVisualViewportHeight > 0 &&
        lastVisualViewportHeight - vv.height > 100;
    lastVisualViewportHeight = vv.height;

    const hasViewportOffset =
        Math.abs(vv.height - window.innerHeight) > 2 || vv.offsetTop > 1;

    if (hasViewportOffset) {
        setMobileViewportStyle({
            top: `${Math.max(0, Math.floor(vv.offsetTop))}px`,
            height: `${Math.floor(vv.height)}px`,
            bottom: 'auto',
        });
    } else {
        setMobileViewportStyle({});
    }

    if (keyboardShrank) {
        void scrollToBottom(false);
    }
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && isOpen.value) {
        isOpen.value = false;
    }
};

watch(isOpen, async (open) => {
    syncViewportLayout();

    if (open) {
        unreadCount.value = 0;
        await nextTick();
        inputRef.value?.focus();
        await fetchSession(messages.value.length > 0);
        if (!isUnmounted) {
            await scrollToBottom(false);
        }
    } else {
        await nextTick();
        syncPositionToViewport();
        triggerRef.value?.focus({ preventScroll: true });
    }
    if (!isUnmounted) {
        syncPolling();
    }
});

watch(isEnabled, (enabled) => {
    if (!enabled) {
        isOpen.value = false;
        unlockBodyScroll();
    }
});

watch(conversationStatus, () => {
    syncPolling();
});

const handleVisibilityChange = () => {
    if (document.hidden) {
        stopPolling();
        return;
    }

    if (
        conversationStatus.value === 'waiting_cs' ||
        conversationStatus.value === 'cs_active'
    ) {
        void fetchSession(true);
    }
    syncPolling();
};

onMounted(async () => {
    document.addEventListener('visibilitychange', handleVisibilityChange);
    window.addEventListener('resize', syncViewportLayout);
    window.addEventListener('keydown', handleKeydown);
    window.visualViewport?.addEventListener('resize', syncViewportLayout);
    window.visualViewport?.addEventListener('scroll', syncViewportLayout);
    syncViewportLayout();

    if (isOpen.value && isEnabled.value) {
        syncViewportLayout();
        unreadCount.value = 0;
        await nextTick();
        inputRef.value?.focus();
        await fetchSession(false);
        if (!isUnmounted) {
            await scrollToBottom(false);
            syncPolling();
        }
    } else if (isEnabled.value && hasLiveCsHint()) {
        await fetchSession(false);
        if (!isUnmounted) {
            syncPolling();
        }
    }
});

onUnmounted(() => {
    isUnmounted = true;
    sessionAbortController?.abort();
    sessionAbortController = null;
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    window.removeEventListener('resize', syncViewportLayout);
    window.removeEventListener('keydown', handleKeydown);
    window.visualViewport?.removeEventListener('resize', syncViewportLayout);
    window.visualViewport?.removeEventListener('scroll', syncViewportLayout);
    unlockBodyScroll();
    stopPolling();
});
</script>

<template>
    <div v-if="isEnabled">
        <!-- Chat Window -->
        <Transition name="chat-window">
            <div
                v-if="isOpen"
                role="dialog"
                :aria-label="`CS ${storeName}`"
                :style="chatWindowStyle"
                class="ai-support-window fixed inset-0 z-50 flex h-dvh w-full flex-col overflow-hidden bg-gradient-to-b from-zinc-900 to-zinc-950 sm:inset-auto sm:right-5 sm:bottom-[5.5rem] sm:h-[min(540px,calc(100dvh-6.75rem))] sm:w-[380px] sm:max-w-[calc(100vw-2.5rem)] sm:origin-bottom-right sm:rounded-2xl sm:border sm:border-white/10 sm:shadow-[0_24px_64px_-16px_rgba(0,0,0,0.5)]"
            >
                <!-- Header -->
                <div
                    class="ai-support-header flex shrink-0 items-center justify-between gap-2 border-b border-white/5 pt-[max(0.75rem,env(safe-area-inset-top))] pr-[max(0.875rem,env(safe-area-inset-right))] pb-3 pl-[max(0.875rem,env(safe-area-inset-left))] sm:px-4 sm:py-3"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div
                            :class="
                                cn(
                                    'flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br',
                                    conversationStatus === 'waiting_cs' ||
                                        conversationStatus === 'cs_active'
                                        ? 'from-emerald-500 to-teal-600'
                                        : 'from-indigo-500 to-violet-600',
                                )
                            "
                        >
                            <Headphones
                                v-if="
                                    conversationStatus === 'waiting_cs' ||
                                    conversationStatus === 'cs_active'
                                "
                                aria-hidden="true"
                                class="size-4 text-white"
                            />
                            <Sparkles
                                v-else
                                aria-hidden="true"
                                class="size-4 text-white"
                            />
                        </div>
                        <div class="min-w-0">
                            <h2 class="truncate text-sm font-medium text-white">
                                CS {{ storeName }}
                            </h2>
                            <p class="truncate text-xs text-white/70">
                                {{ headerSubtitle }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <button
                            v-if="conversationStatus === 'closed'"
                            type="button"
                            class="flex min-h-10 shrink-0 items-center gap-1.5 rounded-lg bg-white/5 px-2.5 py-1.5 text-xs whitespace-nowrap text-white/80 transition-all hover:bg-white/10 hover:text-white active:scale-95 sm:min-h-8 sm:hover:scale-105"
                            @click="startNewChat"
                        >
                            <RotateCcw
                                aria-hidden="true"
                                class="size-3.5 shrink-0"
                            />
                            <span>{{ t('aiSupport.newChat') }}</span>
                        </button>

                        <button
                            type="button"
                            :aria-label="t('aiSupport.closeChat')"
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-white/5 text-white/80 transition-colors hover:bg-white/10 hover:text-white active:scale-95 sm:h-8 sm:w-8"
                            @click="isOpen = false"
                        >
                            <X aria-hidden="true" class="size-5 sm:size-4" />
                        </button>
                    </div>
                </div>

                <!-- Active CS Status Strip -->
                <div
                    v-if="
                        conversationStatus === 'waiting_cs' ||
                        conversationStatus === 'cs_active'
                    "
                    class="ai-support-status flex shrink-0 items-center gap-2 border-b border-white/5 bg-white/[0.03] py-1.5 pr-[max(0.875rem,env(safe-area-inset-right))] pl-[max(0.875rem,env(safe-area-inset-left))] text-[11px] sm:px-4"
                >
                    <template v-if="conversationStatus === 'waiting_cs'">
                        <span
                            class="h-2 w-2 shrink-0 animate-pulse rounded-full bg-amber-400"
                        ></span>
                        <span class="min-w-0 truncate text-amber-300/90">
                            {{ t('aiSupport.waitingCsBanner') }}
                        </span>
                    </template>
                    <template v-else>
                        <span
                            class="h-2 w-2 shrink-0 rounded-full bg-emerald-400"
                        ></span>
                        <span class="min-w-0 truncate text-emerald-300/90">
                            {{ t('aiSupport.connectedCsBanner')
                            }}{{
                                conversation?.assigned_admin_name
                                    ? ` • ${conversation.assigned_admin_name}`
                                    : ''
                            }}
                        </span>
                    </template>
                </div>

                <!-- Messages -->
                <div
                    ref="scrollContainer"
                    role="log"
                    aria-label="Chat messages"
                    aria-live="polite"
                    class="ai-support-messages chat-scroll min-h-0 flex-1 space-y-3 overflow-x-hidden overflow-y-auto overscroll-contain py-3.5 pr-[max(0.75rem,env(safe-area-inset-right))] pl-[max(0.75rem,env(safe-area-inset-left))] sm:p-4"
                >
                    <TransitionGroup name="chat-msg">
                        <div
                            v-for="message in displayedMessages"
                            :key="message.id"
                            :class="
                                cn(
                                    'flex w-full min-w-0',
                                    message.sender_type === 'system'
                                        ? 'justify-center'
                                        : message.sender_type === 'customer'
                                          ? 'justify-end'
                                          : 'justify-start',
                                )
                            "
                        >
                            <!-- System Notice -->
                            <div
                                v-if="message.sender_type === 'system'"
                                class="max-w-[90%] rounded-2xl border border-white/10 bg-white/5 px-3 py-1.5 text-center text-[11px] leading-snug break-words text-white/80"
                            >
                                {{ message.text }}
                            </div>

                            <!-- User / AI / CS Bubble -->
                            <div
                                v-else
                                :class="
                                    cn(
                                        'flex w-full min-w-0 items-end gap-2',
                                        message.sender_type === 'customer'
                                            ? 'justify-end'
                                            : 'justify-start',
                                    )
                                "
                            >
                                <!-- Assistant / CS Avatar -->
                                <div
                                    v-if="message.sender_type !== 'customer'"
                                    :class="
                                        cn(
                                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-br sm:h-8 sm:w-8',
                                            message.sender_type === 'admin'
                                                ? 'from-emerald-500 to-teal-600'
                                                : 'from-indigo-500 to-violet-600',
                                        )
                                    "
                                >
                                    <Headphones
                                        v-if="message.sender_type === 'admin'"
                                        class="size-3.5 text-white sm:size-4"
                                    />
                                    <Sparkles
                                        v-else
                                        class="size-3.5 text-white sm:size-4"
                                    />
                                </div>

                                <!-- Bubble -->
                                <div
                                    :class="
                                        cn(
                                            'min-w-0 rounded-2xl px-3.5 py-2.5 text-[13.5px] leading-relaxed [overflow-wrap:anywhere] break-words sm:px-4 sm:text-sm sm:transition-transform sm:duration-200 sm:hover:-translate-y-0.5 sm:hover:scale-[1.01]',
                                            message.sender_type === 'customer'
                                                ? 'max-w-[85%] rounded-tr-md bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-[0_8px_24px_-4px_rgba(99,102,241,0.4)] sm:max-w-[min(80%,30rem)]'
                                                : message.sender_type ===
                                                    'admin'
                                                  ? 'max-w-[min(84%,calc(100%-2.5rem))] rounded-tl-md border border-emerald-500/30 bg-emerald-950/70 text-emerald-50 shadow-[0_4px_12px_-2px_rgba(16,185,129,0.2)] backdrop-blur-sm sm:max-w-[min(80%,30rem)]'
                                                  : 'max-w-[min(84%,calc(100%-2.5rem))] rounded-tl-md border border-white/10 bg-zinc-800/90 text-zinc-100 shadow-[0_4px_12px_-2px_rgba(0,0,0,0.3)] backdrop-blur-sm sm:max-w-[min(80%,30rem)]',
                                        )
                                    "
                                >
                                    <div
                                        v-if="message.sender_type === 'admin'"
                                        class="mb-1 flex items-center gap-1 text-[11px] font-semibold text-emerald-400"
                                    >
                                        <span class="truncate">
                                            CS{{
                                                message.sender_name
                                                    ? ` • ${message.sender_name}`
                                                    : ''
                                            }}
                                        </span>
                                    </div>
                                    <div
                                        class="min-w-0"
                                        v-html="formatMessageHtml(message.text)"
                                    ></div>

                                    <!-- Interactive CS Option offered inside AI reply bubble -->
                                    <div
                                        v-if="
                                            csOfferMessageId === message.id &&
                                            conversationStatus === 'ai' &&
                                            !isSending &&
                                            !isEscalating
                                        "
                                        class="mt-3 flex flex-wrap items-center gap-2 border-t border-white/10 pt-2.5"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-3.5 py-2 text-xs font-medium text-white shadow-[0_4px_14px_-2px_rgba(99,102,241,0.5)] transition-all hover:from-indigo-500 hover:to-violet-500 active:scale-95 sm:min-h-0 sm:px-3 sm:py-1.5 sm:hover:scale-[1.02]"
                                            @click="connectToCs"
                                        >
                                            <Headphones
                                                class="size-3.5 shrink-0"
                                            />
                                            <span>{{
                                                t('aiSupport.connectToCs')
                                            }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </TransitionGroup>

                    <!-- Typing Indicator -->
                    <Transition name="typing-fade">
                        <div
                            v-if="isSending || isEscalating"
                            role="status"
                            aria-live="polite"
                            class="flex w-full justify-start"
                        >
                            <span class="sr-only">{{
                                t('aiSupport.typingSrOnly')
                            }}</span>
                            <div class="flex items-end gap-2">
                                <div
                                    aria-hidden="true"
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 sm:h-8 sm:w-8"
                                >
                                    <Sparkles
                                        class="size-3.5 text-white sm:size-4"
                                    />
                                </div>
                                <div
                                    aria-hidden="true"
                                    class="inline-flex items-center gap-1 rounded-2xl rounded-tl-md border border-white/10 bg-zinc-800/90 px-4 py-3 backdrop-blur-sm"
                                >
                                    <span
                                        class="typing-dot h-2 w-2 rounded-full bg-white/60"
                                        style="animation-delay: 0ms"
                                    ></span>
                                    <span
                                        class="typing-dot h-2 w-2 rounded-full bg-white/60"
                                        style="animation-delay: 150ms"
                                    ></span>
                                    <span
                                        class="typing-dot h-2 w-2 rounded-full bg-white/60"
                                        style="animation-delay: 300ms"
                                    ></span>
                                </div>
                            </div>
                        </div>
                    </Transition>

                    <!-- Quick Template Prompts -->
                    <div
                        v-if="
                            remainingQuickPrompts.length > 0 &&
                            !isSending &&
                            !isEscalating
                        "
                        class="flex flex-wrap gap-2 pt-1 pl-0 sm:gap-1.5 sm:pl-10"
                    >
                        <button
                            v-for="prompt in remainingQuickPrompts"
                            :key="prompt"
                            type="button"
                            class="max-w-full rounded-2xl border border-white/10 bg-white/5 px-3 py-2 text-left text-xs leading-snug break-words text-zinc-300 transition-all hover:border-indigo-400/50 hover:bg-indigo-500/15 hover:text-white active:scale-95 sm:rounded-full sm:py-1.5"
                            @click="sendMessage(prompt)"
                        >
                            {{ prompt }}
                        </button>
                    </div>
                </div>

                <!-- Input -->
                <form
                    class="ai-support-form shrink-0 border-t border-white/5 pt-2.5 pr-[max(0.75rem,env(safe-area-inset-right))] pb-[max(0.75rem,env(safe-area-inset-bottom))] pl-[max(0.75rem,env(safe-area-inset-left))] sm:p-3"
                    @submit.prevent="sendMessage()"
                >
                    <div
                        class="flex items-center gap-2 rounded-xl border border-white/10 bg-zinc-800/50 py-1 pr-1 pl-3.5 backdrop-blur-sm transition-colors focus-within:border-white/30 focus-within:bg-zinc-800/70 focus-within:ring-2 focus-within:ring-indigo-400/70 sm:px-4 sm:py-2"
                    >
                        <input
                            ref="inputRef"
                            v-model="input"
                            type="text"
                            maxlength="500"
                            :placeholder="inputPlaceholder"
                            :disabled="isSending || isEscalating"
                            :aria-label="t('aiSupport.inputAria')"
                            class="ai-support-input w-full min-w-0 flex-1 bg-transparent text-base text-white outline-none placeholder:text-white/60 disabled:cursor-not-allowed sm:text-sm"
                        />
                        <button
                            type="submit"
                            :disabled="
                                isSending || isEscalating || !input.trim()
                            "
                            :aria-label="t('aiSupport.sendAria')"
                            :class="
                                cn(
                                    'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg transition-all active:scale-90 sm:h-8 sm:w-8',
                                    input.trim() && !isSending && !isEscalating
                                        ? 'bg-indigo-600 text-white hover:bg-indigo-500 sm:hover:scale-105'
                                        : 'bg-white/5 text-white/50',
                                )
                            "
                        >
                            <Send aria-hidden="true" class="size-4" />
                        </button>
                    </div>
                </form>
            </div>
        </Transition>

        <!-- Floating Trigger Button -->
        <button
            ref="triggerRef"
            type="button"
            draggable="false"
            :style="bubbleStyle"
            :class="
                cn(
                    'ai-support-trigger fixed right-[max(1rem,env(safe-area-inset-right))] z-50 h-12 w-12 touch-none items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-[0_8px_24px_-4px_rgba(99,102,241,0.5)] transition-[scale,box-shadow] duration-150 select-none sm:right-5 sm:h-14 sm:w-14',
                    mainLayoutState.hasMobileStickyBar
                        ? 'bottom-[calc(8.75rem+env(safe-area-inset-bottom))] lg:bottom-5'
                        : 'bottom-[max(1rem,env(safe-area-inset-bottom))] sm:bottom-5',
                    isBubbleDragging
                        ? 'scale-105 cursor-grabbing shadow-[0_14px_32px_-4px_rgba(99,102,241,0.65)]'
                        : 'cursor-grab hover:scale-105',
                    isOpen ? 'ai-support-trigger--open hidden sm:flex' : 'flex',
                )
            "
            :aria-label="
                isOpen ? t('aiSupport.closeCs') : t('aiSupport.openCs')
            "
            @pointerdown="handleTriggerPointerDown"
            @dragstart.prevent
            @click="handleTriggerClick"
        >
            <X
                v-if="isOpen"
                aria-hidden="true"
                class="pointer-events-none h-5 w-5 sm:h-6 sm:w-6"
            />
            <MessageCircle
                v-else
                aria-hidden="true"
                class="pointer-events-none h-5 w-5 sm:h-6 sm:w-6"
            />
            <span
                v-if="!isOpen && unreadCount > 0"
                class="pointer-events-none absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-500 px-1 text-[11px] font-bold text-white shadow"
            >
                {{ unreadCount > 9 ? '9+' : unreadCount }}
            </span>
        </button>
    </div>
</template>

<style scoped>
.chat-scroll {
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.12) transparent;
}

.chat-scroll::-webkit-scrollbar {
    width: 5px;
}

.chat-scroll::-webkit-scrollbar-track {
    background: transparent;
}

.chat-scroll::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.12);
    border-radius: 9999px;
}

.chat-scroll::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.22);
}

.chat-window-enter-active,
.chat-window-leave-active {
    transition:
        opacity 0.22s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
}

.chat-window-enter-from,
.chat-window-leave-to {
    opacity: 0;
    transform: translateY(16px);
}

@media (min-width: 640px) and (min-height: 501px) {
    .chat-window-enter-from,
    .chat-window-leave-to {
        transform: translateY(12px) scale(0.96);
    }
}

@media (max-height: 500px) {
    .ai-support-window {
        inset: 0;
        width: 100%;
        max-width: 100%;
        height: 100dvh;
        border-radius: 0;
        border-width: 0;
        box-shadow: none;
    }

    .ai-support-header {
        padding-top: max(0.5rem, env(safe-area-inset-top));
        padding-bottom: 0.5rem;
        padding-left: max(0.875rem, env(safe-area-inset-left));
        padding-right: max(0.875rem, env(safe-area-inset-right));
    }

    .ai-support-status {
        padding-left: max(0.875rem, env(safe-area-inset-left));
        padding-right: max(0.875rem, env(safe-area-inset-right));
    }

    .ai-support-messages {
        padding-left: max(0.75rem, env(safe-area-inset-left));
        padding-right: max(0.75rem, env(safe-area-inset-right));
    }

    .ai-support-form {
        padding-top: 0.5rem;
        padding-bottom: max(0.5rem, env(safe-area-inset-bottom));
        padding-left: max(0.75rem, env(safe-area-inset-left));
        padding-right: max(0.75rem, env(safe-area-inset-right));
    }

    .ai-support-trigger--open {
        display: none;
    }
}

@media (hover: none) and (pointer: coarse) {
    .ai-support-input {
        font-size: 1rem;
    }
}

.chat-msg-enter-active {
    transition:
        opacity 0.35s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}

.chat-msg-enter-from {
    opacity: 0;
    transform: translateY(12px) scale(0.96);
}

.typing-fade-enter-active,
.typing-fade-leave-active {
    transition:
        opacity 0.2s ease-out,
        transform 0.2s ease-out;
}

.typing-fade-enter-from,
.typing-fade-leave-to {
    opacity: 0;
    transform: scale(0.9);
}

@keyframes typing-bounce {
    0%,
    100% {
        opacity: 0.4;
        transform: translateY(0);
    }
    50% {
        opacity: 1;
        transform: translateY(-4px);
    }
}

.typing-dot {
    animation: typing-bounce 0.8s ease-in-out infinite;
}
</style>
