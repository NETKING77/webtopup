<script setup lang="ts">
import {
    destroy as supportChatsDestroy,
    feed as supportChatsFeed,
    purge as supportChatsPurge,
    reply as supportChatsReply,
    sendTemplate as supportChatsSendTemplate,
    show as supportChatsShow,
    updateStatus as supportChatsStatus,
    updateTemplates as supportChatsUpdateTemplates,
} from '@/actions/App/Http/Controllers/Cms/Support/SupportChatController';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import { useSwal } from '@/composables/useSwal';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import dayjs from 'dayjs';
import {
    AlertTriangle,
    Bot,
    CheckCircle2,
    Database,
    FileText,
    Headphones,
    MessageSquarePlus,
    RefreshCw,
    RotateCcw,
    Send,
    Trash2,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import type {
    CustomAction,
    Message as VacMessage,
    Room as VacRoom,
} from 'vue-advanced-chat';

defineOptions({ layout: AppLayout });

let chatElementRegistered = false;
let chatRegisterPromise: Promise<void> | null = null;

const ensureVueAdvancedChatRegistered = async () => {
    if (chatElementRegistered) {
        return;
    }

    if (!chatRegisterPromise) {
        chatRegisterPromise = import('vue-advanced-chat')
            .then(({ register }) => {
                register();
                chatElementRegistered = true;
            })
            .catch((error) => {
                chatRegisterPromise = null;
                throw error;
            });
    }

    await chatRegisterPromise;
};

type ConversationStatus = 'ai' | 'waiting_cs' | 'cs_active' | 'closed';
type SenderType = 'customer' | 'template' | 'ai' | 'admin' | 'system';
type PurgeScope = 'closed' | 'ai' | 'older_than' | 'all';

interface LatestMessagePreview {
    body: string;
    sender_type: SenderType;
    created_at: string | null;
}

interface ConversationItem {
    id: number;
    customer_name: string;
    customer_email: string | null;
    status: ConversationStatus;
    status_label: string;
    is_human_handled: boolean;
    assigned_admin_id: number | null;
    assigned_admin_name: string | null;
    unread_for_admin: number;
    unread_for_customer: number;
    escalated_at: string | null;
    last_message_at: string | null;
    closed_at: string | null;
    latest_message: LatestMessagePreview | null;
}

interface MessageItem {
    id: number;
    sender_type: SenderType;
    role: 'user' | 'model';
    sender_name: string | null;
    text: string;
    created_at: string | null;
}

interface ConversationCounts {
    all: number;
    waiting_cs: number;
    cs_active: number;
    ai: number;
    closed: number;
    unread: number;
    messages_total: number;
}

interface ReplyTemplates {
    first_reply: string;
    last_reply: string;
    auto_send_first_reply: boolean;
    auto_send_last_reply: boolean;
    defaults: {
        first_reply: string;
        last_reply: string;
    };
    placeholders: Record<string, string>;
}

const props = defineProps<{
    initialConversations: ConversationItem[];
    initialCounts: ConversationCounts;
    initialSelectedConversation: ConversationItem | null;
    initialMessages: MessageItem[];
    initialTemplates: ReplyTemplates;
}>();

const { confirm, toast } = useSwal();
const page = usePage();

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Dasbor', href: '/cms/dashboard' },
    { title: 'Live Chat CS', href: '/cms/support/chats' },
];

usePageBreadcrumbs(breadcrumbItems);

const CURRENT_ADMIN_SENDER_ID = 'admin';

const conversations = ref<ConversationItem[]>(props.initialConversations);
const counts = ref<ConversationCounts>(props.initialCounts);
const selectedConversation = ref<ConversationItem | null>(
    props.initialSelectedConversation,
);
const messages = ref<MessageItem[]>(props.initialMessages);
const templates = ref<ReplyTemplates>(props.initialTemplates);

const statusFilter = ref<string>('all');
const isUpdatingStatus = ref(false);
const isSendingTemplate = ref(false);
const isDeletingConversation = ref(false);
const messagesLoaded = ref(true);
const chatReady = ref(chatElementRegistered);

// Template Settings Modal
const isTemplateModalOpen = ref(false);
const isSavingTemplates = ref(false);
const activeTemplateField = ref<'first_reply' | 'last_reply'>('first_reply');
const templateForm = ref({
    first_reply: props.initialTemplates.first_reply,
    last_reply: props.initialTemplates.last_reply,
    auto_send_first_reply: props.initialTemplates.auto_send_first_reply,
    auto_send_last_reply: props.initialTemplates.auto_send_last_reply,
});

// Purge History Modal
const isPurgeModalOpen = ref(false);
const isPurging = ref(false);
const purgeScope = ref<PurgeScope>('closed');
const purgeOlderThanDays = ref<number>(30);
const purgeIncludeActive = ref<boolean>(false);
const purgeConfirmChecked = ref<boolean>(false);

const purgeDayPresets = [7, 14, 30, 90];

let pollTimer: ReturnType<typeof setInterval> | null = null;
let feedAbortController: AbortController | null = null;
let isFetchingFeed = false;

const currentAdminName = computed(() => {
    const authUser = page.props.auth?.user as
        | { name?: string }
        | null
        | undefined;
    return authUser?.name || 'CS Admin';
});

const storeName = computed(() => {
    const setting = page.props.setting as { title?: string } | null | undefined;
    return setting?.title || 'GGStore.Id';
});

const previewTemplate = (rawTemplate: string): string => {
    const rawCustomer = selectedConversation.value?.customer_name?.trim() || '';
    const customerName =
        rawCustomer !== '' && rawCustomer.toLowerCase() !== 'pengunjung'
            ? rawCustomer
            : 'Kak';

    return rawTemplate
        .replaceAll('{customer_name}', customerName)
        .replaceAll('{admin_name}', currentAdminName.value)
        .replaceAll('{app_name}', storeName.value)
        .trim();
};

const firstReplyPreview = computed(() =>
    previewTemplate(templates.value.first_reply),
);

const lastReplyPreview = computed(() =>
    previewTemplate(templates.value.last_reply),
);

const escapeXml = (value: string): string =>
    value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

const makeAvatarDataUri = (label: string, bg: string, fg = '#ffffff') => {
    const initial = escapeXml((label.trim().charAt(0) || 'P').toUpperCase());
    const safeBg = escapeXml(bg);
    const safeFg = escapeXml(fg);
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64"><rect width="64" height="64" rx="32" fill="${safeBg}"/><text x="50%" y="53%" dominant-baseline="middle" text-anchor="middle" fill="${safeFg}" font-family="system-ui,sans-serif" font-size="26" font-weight="700">${initial}</text></svg>`;
    return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
};

const statusColor = (status: ConversationStatus): string => {
    switch (status) {
        case 'waiting_cs':
            return '#f59e0b';
        case 'cs_active':
            return '#10b981';
        case 'ai':
            return '#0ea5e9';
        case 'closed':
            return '#64748b';
    }
};

const filterTabs = computed(() => [
    { key: 'all', label: 'Semua', count: counts.value.all },
    { key: 'waiting_cs', label: 'Menunggu CS', count: counts.value.waiting_cs },
    { key: 'cs_active', label: 'CS Aktif', count: counts.value.cs_active },
    { key: 'ai', label: 'AI', count: counts.value.ai },
    { key: 'closed', label: 'Selesai', count: counts.value.closed },
]);

const selectedRoomId = computed(() =>
    selectedConversation.value ? String(selectedConversation.value.id) : '',
);

const chatWorkspaceHeight = computed(() =>
    selectedConversation.value
        ? 'clamp(420px, calc(100dvh - 19.5rem), 760px)'
        : 'clamp(440px, calc(100dvh - 16.5rem), 760px)',
);

const formatTimestamp = (iso: string | null): string => {
    if (!iso) {
        return '';
    }
    return dayjs(iso).format('HH:mm');
};

const formatDate = (iso: string | null): string => {
    if (!iso) {
        return '';
    }
    return dayjs(iso).format('DD MMMM YYYY');
};

const vacRooms = computed<VacRoom[]>(() =>
    conversations.value.map((conv, index) => {
        const isOnline =
            conv.status === 'waiting_cs' || conv.status === 'cs_active';
        const roomLabel = `[${conv.status_label}] ${conv.customer_name}`;
        const customerAvatar = makeAvatarDataUri(
            conv.customer_name,
            statusColor(conv.status),
        );

        return {
            roomId: String(conv.id),
            roomName: roomLabel,
            avatar: customerAvatar,
            unreadCount: conv.unread_for_admin,
            index: conversations.value.length - index,
            lastMessage: conv.latest_message
                ? {
                      content: conv.latest_message.body,
                      senderId:
                          conv.latest_message.sender_type === 'admin'
                              ? CURRENT_ADMIN_SENDER_ID
                              : conv.latest_message.sender_type,
                      username:
                          conv.latest_message.sender_type === 'customer'
                              ? conv.customer_name
                              : conv.latest_message.sender_type === 'admin'
                                ? 'CS'
                                : 'AI',
                      timestamp: formatTimestamp(
                          conv.latest_message.created_at,
                      ),
                      distributed: true,
                      seen: conv.unread_for_admin === 0,
                      new: conv.unread_for_admin > 0,
                  }
                : undefined,
            users: [
                {
                    _id: CURRENT_ADMIN_SENDER_ID,
                    username: conv.assigned_admin_name || 'CS Admin',
                    avatar: makeAvatarDataUri('C', '#10b981'),
                    status: {
                        state: 'online',
                        lastChanged: 'online',
                    },
                },
                {
                    _id: `customer-${conv.id}`,
                    username: conv.customer_name,
                    avatar: customerAvatar,
                    status: {
                        state: isOnline ? 'online' : 'offline',
                        lastChanged: conv.customer_email || 'Pengunjung',
                    },
                },
                {
                    _id: 'ai',
                    username: 'Asisten AI',
                    avatar: makeAvatarDataUri('A', '#f59e0b', '#0f172a'),
                    status: {
                        state: 'online',
                        lastChanged: 'Otomatis',
                    },
                },
            ],
        };
    }),
);

const vacMessages = computed<VacMessage[]>(() => {
    const activeId = selectedConversation.value?.id ?? 0;

    return messages.value.map((msg) => {
        if (msg.sender_type === 'system') {
            return {
                _id: String(msg.id),
                senderId: 'system',
                content: msg.text,
                date: formatDate(msg.created_at),
                timestamp: formatTimestamp(msg.created_at),
                system: true,
                disableActions: true,
                disableReactions: true,
            };
        }

        const isAdmin = msg.sender_type === 'admin';
        const isCustomer = msg.sender_type === 'customer';
        const senderId = isAdmin
            ? CURRENT_ADMIN_SENDER_ID
            : isCustomer
              ? `customer-${activeId}`
              : 'ai';

        const username = isAdmin
            ? `CS • ${msg.sender_name || 'Admin'}`
            : isCustomer
              ? msg.sender_name ||
                selectedConversation.value?.customer_name ||
                'Pelanggan'
              : msg.sender_type === 'template'
                ? 'Template / FAQ'
                : 'Asisten AI';

        return {
            _id: String(msg.id),
            senderId,
            username,
            content: msg.text,
            date: formatDate(msg.created_at),
            timestamp: formatTimestamp(msg.created_at),
            distributed: true,
            seen: true,
            disableActions: true,
            disableReactions: true,
        };
    });
});

const vacMenuActions = computed<CustomAction[]>(() => {
    const status = selectedConversation.value?.status;
    if (!status) {
        return [];
    }

    const actions: CustomAction[] = [
        {
            name: 'template_first',
            title: 'Kirim Balasan Pertama',
        },
        {
            name: 'template_last',
            title: 'Kirim Balasan Terakhir',
        },
    ];

    if (status !== 'cs_active') {
        actions.push({
            name: 'cs_active',
            title: status === 'closed' ? 'Buka Kembali (CS)' : 'Ambil Alih CS',
        });
    }
    if (status === 'waiting_cs' || status === 'cs_active') {
        actions.push({
            name: 'ai',
            title: 'Kembalikan ke AI',
        });
    }
    if (status !== 'closed') {
        actions.push({
            name: 'closed',
            title: 'Selesaikan Sesi',
        });
    }

    actions.push({
        name: 'delete_conversation',
        title: 'Hapus Riwayat Chat',
    });

    return actions;
});

const vacTextMessages = {
    ROOMS_EMPTY: 'Belum ada percakapan masuk',
    ROOM_EMPTY: 'Pilih percakapan untuk mulai membalas',
    NEW_MESSAGES: 'Pesan Baru',
    MESSAGE_DELETED: 'Pesan dihapus',
    MESSAGES_EMPTY: 'Belum ada pesan pada percakapan ini',
    CONVERSATION_STARTED: 'Percakapan dimulai pada:',
    TYPE_MESSAGE: 'Ketik balasan sebagai CS...',
    SEARCH: 'Cari nama atau pesan...',
    IS_ONLINE: 'Aktif',
    LAST_SEEN: 'Status: ',
    IS_TYPING: 'sedang mengetik...',
    CANCEL_SELECT_MESSAGE: 'Batal',
};

const vacUsernameOptions = {
    minUsers: 1,
    currentUser: true,
};

const vacStyles = {
    general: {
        color: '#f3f4f6',
        backgroundInput: '#1a1e24',
        borderStyle: '1px solid #363d4a',
    },
    container: {
        borderRadius: '12px',
        boxShadow: 'none',
    },
    header: {
        background: '#232830',
    },
    footer: {
        background: '#232830',
        borderStyleInputSelected: '1px solid #fbbf24',
    },
    content: {
        background: '#1a1e24',
    },
    sidemenu: {
        background: '#232830',
        backgroundHover: '#2b313c',
        backgroundActive: '#2b313c',
    },
    message: {
        background: '#232830',
        backgroundMe: '#059669',
        color: '#f3f4f6',
        colorMe: '#ffffff',
        colorStarted: '#9ca3af',
        colorTimestamp: '#cbd5e1',
        backgroundSystem: '#2b313c',
        colorSystem: '#9ca3af',
    },
};

const appendMessages = (incoming: MessageItem[]) => {
    for (const msg of incoming) {
        if (!messages.value.some((m) => m.id === msg.id)) {
            messages.value.push(msg);
        }
    }
};

const upsertConversation = (updated: ConversationItem) => {
    const idx = conversations.value.findIndex((c) => c.id === updated.id);
    if (idx !== -1) {
        conversations.value[idx] = updated;
    } else if (
        statusFilter.value === 'all' ||
        statusFilter.value === updated.status
    ) {
        conversations.value.unshift(updated);
    }
};

let isUnmounted = false;
let messagesAbortController: AbortController | null = null;

const fetchFeed = async () => {
    if (isUnmounted || isFetchingFeed) {
        return;
    }

    isFetchingFeed = true;
    feedAbortController = new AbortController();
    try {
        const query: Record<string, string | number> = {};
        if (statusFilter.value !== 'all') {
            query.status = statusFilter.value;
        }
        if (selectedConversation.value) {
            query.selected_id = selectedConversation.value.id;
        }

        const response = await axios.get(supportChatsFeed.url({ query }), {
            signal: feedAbortController.signal,
        });
        if (isUnmounted) {
            return;
        }

        conversations.value = response.data?.conversations ?? [];
        counts.value = response.data?.counts ?? counts.value;

        if (response.data?.selected_conversation) {
            selectedConversation.value = response.data.selected_conversation;
            messages.value = response.data.messages ?? [];
        } else if (selectedConversation.value) {
            selectedConversation.value = null;
            messages.value = [];
        }
    } catch {
        // Ignore transient or aborted polling failures.
    } finally {
        isFetchingFeed = false;
        feedAbortController = null;
    }
};

const handleFetchMessages = async (event: CustomEvent) => {
    if (isUnmounted) {
        return;
    }

    const payload = event.detail?.[0];
    const roomId = Number(payload?.room?.roomId);
    if (!roomId) {
        return;
    }

    messagesAbortController?.abort();
    const controller = new AbortController();
    messagesAbortController = controller;

    messagesLoaded.value = false;
    try {
        const response = await axios.get(supportChatsShow.url(roomId), {
            signal: controller.signal,
        });
        if (isUnmounted || controller.signal.aborted) {
            return;
        }

        selectedConversation.value = response.data?.conversation ?? null;
        messages.value = response.data?.messages ?? [];

        const idx = conversations.value.findIndex((c) => c.id === roomId);
        if (idx !== -1) {
            const prevUnread = conversations.value[idx].unread_for_admin ?? 0;
            conversations.value[idx] = {
                ...conversations.value[idx],
                unread_for_admin: 0,
            };
            if (prevUnread > 0) {
                counts.value = {
                    ...counts.value,
                    unread: Math.max(0, counts.value.unread - prevUnread),
                };
            }
        }
    } catch (error) {
        if (isUnmounted || controller.signal.aborted || axios.isCancel(error)) {
            return;
        }
        toast.fire({
            icon: 'error',
            title: 'Gagal memuat percakapan.',
        });
    } finally {
        if (!isUnmounted && !controller.signal.aborted) {
            messagesLoaded.value = true;
        }
        if (messagesAbortController === controller) {
            messagesAbortController = null;
        }
    }
};

const handleSendMessage = async (event: CustomEvent) => {
    const payload = event.detail?.[0];
    const roomId = Number(payload?.roomId || selectedConversation.value?.id);
    const content = String(payload?.content ?? '').trim();

    if (!roomId || !content) {
        return;
    }

    try {
        const response = await axios.post(supportChatsReply.url(roomId), {
            message: content,
        });

        if (response.data?.conversation) {
            selectedConversation.value = response.data.conversation;
            upsertConversation(response.data.conversation);
        }
        if (response.data?.message) {
            appendMessages([response.data.message]);
        }
    } catch {
        toast.fire({
            icon: 'error',
            title: 'Gagal mengirim balasan CS.',
        });
    }
};

const changeStatus = async (
    nextStatus: 'cs_active' | 'ai' | 'closed',
    roomIdOverride?: number,
) => {
    const targetId = roomIdOverride ?? selectedConversation.value?.id;
    if (!targetId || isUpdatingStatus.value) {
        return;
    }

    isUpdatingStatus.value = true;
    try {
        const response = await axios.patch(supportChatsStatus.url(targetId), {
            status: nextStatus,
        });

        if (response.data?.conversation) {
            selectedConversation.value = response.data.conversation;
            upsertConversation(response.data.conversation);
        }

        if (Array.isArray(response.data?.messages)) {
            appendMessages(response.data.messages);
        } else if (response.data?.message) {
            appendMessages([response.data.message]);
        }

        void fetchFeed();
    } catch {
        toast.fire({
            icon: 'error',
            title: 'Gagal mengubah status percakapan.',
        });
    } finally {
        isUpdatingStatus.value = false;
    }
};

const sendQuickTemplate = async (
    type: 'first' | 'last',
    closeAfter = false,
    roomIdOverride?: number,
) => {
    const targetId = roomIdOverride ?? selectedConversation.value?.id;
    if (!targetId || isSendingTemplate.value) {
        return;
    }

    isSendingTemplate.value = true;
    try {
        const response = await axios.post(
            supportChatsSendTemplate.url(targetId),
            {
                type,
                close_after: closeAfter,
            },
        );

        if (response.data?.conversation) {
            selectedConversation.value = response.data.conversation;
            upsertConversation(response.data.conversation);
        }

        if (Array.isArray(response.data?.messages)) {
            appendMessages(response.data.messages);
        } else if (response.data?.message) {
            appendMessages([response.data.message]);
        }

        if (closeAfter) {
            void fetchFeed();
        }

        toast.fire({
            icon: 'success',
            title:
                type === 'first'
                    ? 'Template balasan pertama terkirim.'
                    : closeAfter
                      ? 'Balasan terakhir terkirim & sesi diselesaikan.'
                      : 'Template balasan terakhir terkirim.',
        });
    } catch {
        toast.fire({
            icon: 'error',
            title: 'Gagal mengirim template balasan.',
        });
    } finally {
        isSendingTemplate.value = false;
    }
};

const openTemplateModal = () => {
    templateForm.value = {
        first_reply: templates.value.first_reply,
        last_reply: templates.value.last_reply,
        auto_send_first_reply: templates.value.auto_send_first_reply,
        auto_send_last_reply: templates.value.auto_send_last_reply,
    };
    isTemplateModalOpen.value = true;
};

const insertPlaceholder = (token: string) => {
    const field = activeTemplateField.value;
    const current = templateForm.value[field];
    const needsSpace = current.length > 0 && !/\s$/.test(current);
    templateForm.value[field] = `${current}${needsSpace ? ' ' : ''}${token}`;
};

const resetTemplateField = (field: 'first_reply' | 'last_reply') => {
    templateForm.value[field] = templates.value.defaults[field];
};

const saveTemplates = async () => {
    const firstReply = templateForm.value.first_reply.trim();
    const lastReply = templateForm.value.last_reply.trim();

    if (!firstReply || !lastReply) {
        toast.fire({
            icon: 'warning',
            title: 'Template balasan pertama dan terakhir tidak boleh kosong.',
        });
        return;
    }

    isSavingTemplates.value = true;
    try {
        const response = await axios.put(supportChatsUpdateTemplates.url(), {
            first_reply: firstReply,
            last_reply: lastReply,
            auto_send_first_reply: templateForm.value.auto_send_first_reply,
            auto_send_last_reply: templateForm.value.auto_send_last_reply,
        });

        if (response.data?.templates) {
            templates.value = response.data.templates;
        }

        isTemplateModalOpen.value = false;
        toast.fire({
            icon: 'success',
            title: 'Template balasan CS berhasil disimpan.',
        });
    } catch {
        toast.fire({
            icon: 'error',
            title: 'Gagal menyimpan template balasan.',
        });
    } finally {
        isSavingTemplates.value = false;
    }
};

const deleteSingleConversation = async (roomIdOverride?: number) => {
    const targetId = roomIdOverride ?? selectedConversation.value?.id;
    if (!targetId || isDeletingConversation.value) {
        return;
    }

    const targetConv =
        conversations.value.find((c) => c.id === targetId) ??
        selectedConversation.value;
    const customerLabel = targetConv?.customer_name || `#${targetId}`;

    const result = await confirm({
        title: 'Hapus Riwayat Chat?',
        text: `Percakapan dengan "${customerLabel}" beserta seluruh pesannya akan dihapus permanen dari database.`,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
    });

    if (!result.isConfirmed) {
        return;
    }

    isDeletingConversation.value = true;
    try {
        const response = await axios.delete(supportChatsDestroy.url(targetId));
        const deletedMessages = Number(response.data?.deleted_messages ?? 0);

        conversations.value = conversations.value.filter(
            (c) => c.id !== targetId,
        );

        if (selectedConversation.value?.id === targetId) {
            selectedConversation.value = null;
            messages.value = [];
        }

        await fetchFeed();

        toast.fire({
            icon: 'success',
            title: `Riwayat chat dihapus (${deletedMessages} pesan dibersihkan).`,
        });
    } catch {
        toast.fire({
            icon: 'error',
            title: 'Gagal menghapus riwayat chat.',
        });
    } finally {
        isDeletingConversation.value = false;
    }
};

const openPurgeModal = () => {
    purgeScope.value = counts.value.closed > 0 ? 'closed' : 'older_than';
    purgeOlderThanDays.value = 30;
    purgeIncludeActive.value = false;
    purgeConfirmChecked.value = false;
    isPurgeModalOpen.value = true;
};

const requiresExtraPurgeConfirmation = computed(
    () =>
        purgeScope.value === 'all' ||
        (purgeScope.value === 'older_than' && purgeIncludeActive.value),
);

const canSubmitPurge = computed(() => {
    if (isPurging.value || counts.value.all === 0) {
        return false;
    }
    if (purgeScope.value === 'closed' && counts.value.closed === 0) {
        return false;
    }
    if (purgeScope.value === 'ai' && counts.value.ai === 0) {
        return false;
    }
    if (
        purgeScope.value === 'older_than' &&
        (!purgeOlderThanDays.value || purgeOlderThanDays.value < 1)
    ) {
        return false;
    }
    if (requiresExtraPurgeConfirmation.value && !purgeConfirmChecked.value) {
        return false;
    }
    return true;
});

const executePurgeHistory = async () => {
    if (!canSubmitPurge.value) {
        return;
    }

    isPurging.value = true;
    try {
        const payload: Record<string, string | number | boolean> = {
            scope: purgeScope.value,
        };

        if (purgeScope.value === 'older_than') {
            payload.older_than_days = Math.max(
                1,
                Math.floor(Number(purgeOlderThanDays.value) || 30),
            );
            payload.include_active = purgeIncludeActive.value;
        }

        const response = await axios.delete(supportChatsPurge.url(), {
            data: payload,
        });

        const deletedConversations = Number(
            response.data?.deleted_conversations ?? 0,
        );
        const deletedMessages = Number(response.data?.deleted_messages ?? 0);

        isPurgeModalOpen.value = false;
        await fetchFeed();

        toast.fire({
            icon: deletedConversations > 0 ? 'success' : 'info',
            title:
                deletedConversations > 0
                    ? `${deletedConversations} percakapan & ${deletedMessages} pesan dihapus dari database.`
                    : 'Tidak ada riwayat chat yang cocok untuk dihapus.',
        });
    } catch {
        toast.fire({
            icon: 'error',
            title: 'Gagal membersihkan riwayat chat.',
        });
    } finally {
        isPurging.value = false;
    }
};

const handleMenuAction = (event: CustomEvent) => {
    const payload = event.detail?.[0];
    const actionName = payload?.action?.name;
    const roomId = Number(payload?.roomId);

    if (
        actionName === 'cs_active' ||
        actionName === 'ai' ||
        actionName === 'closed'
    ) {
        void changeStatus(actionName, roomId || undefined);
    } else if (actionName === 'template_first') {
        void sendQuickTemplate('first', false, roomId || undefined);
    } else if (actionName === 'template_last') {
        void sendQuickTemplate('last', false, roomId || undefined);
    } else if (actionName === 'delete_conversation') {
        void deleteSingleConversation(roomId || undefined);
    }
};

const stopPolling = () => {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const startPolling = () => {
    stopPolling();
    if (isUnmounted || document.hidden) {
        return;
    }

    pollTimer = setInterval(() => {
        if (!isUnmounted && !document.hidden) {
            void fetchFeed();
        }
    }, 5000);
};

const handleVisibilityChange = () => {
    if (isUnmounted) {
        return;
    }
    if (document.hidden) {
        stopPolling();
    } else {
        void fetchFeed();
        startPolling();
    }
};

watch(statusFilter, () => {
    void fetchFeed();
});

watch([purgeScope, purgeIncludeActive], () => {
    purgeConfirmChecked.value = false;
});

onMounted(async () => {
    document.addEventListener('visibilitychange', handleVisibilityChange);
    startPolling();

    if (!chatReady.value) {
        try {
            await ensureVueAdvancedChatRegistered();
            if (!isUnmounted) {
                chatReady.value = true;
            }
        } catch {
            // Leave chatReady false if dynamic import fails.
        }
    }
});

onUnmounted(() => {
    isUnmounted = true;
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    stopPolling();
    feedAbortController?.abort();
    feedAbortController = null;
    messagesAbortController?.abort();
    messagesAbortController = null;
});
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-3 rounded-xl">
        <Head title="Live Chat CS" />

        <!-- Header & Global Tools -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <Heading
                title="Live Chat CS"
                description="Pantau percakapan pelanggan, gunakan template balasan cepat, dan kelola riwayat chat."
            />
            <div class="flex flex-wrap items-center gap-2">
                <Badge
                    v-if="counts.waiting_cs > 0"
                    class="border border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-400"
                >
                    {{ counts.waiting_cs }} Menunggu CS
                </Badge>

                <Button variant="outline" size="sm" @click="openTemplateModal">
                    <FileText class="h-3.5 w-3.5" />
                    Template Balasan
                </Button>

                <Button
                    variant="outline"
                    size="sm"
                    :disabled="counts.all === 0"
                    @click="openPurgeModal"
                >
                    <Database class="h-3.5 w-3.5" />
                    Bersihkan Riwayat
                </Button>

                <Button variant="outline" size="sm" @click="fetchFeed">
                    <RefreshCw class="h-3.5 w-3.5" />
                    Refresh
                </Button>
            </div>
        </div>

        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-for="tab in filterTabs"
                    :key="tab.key"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition"
                    :class="
                        statusFilter === tab.key
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border bg-card text-muted-foreground hover:text-foreground'
                    "
                    @click="statusFilter = tab.key"
                >
                    <span>{{ tab.label }}</span>
                    <span
                        class="rounded-full px-1.5 text-[10px]"
                        :class="
                            statusFilter === tab.key
                                ? 'bg-primary-foreground/20'
                                : 'bg-muted'
                        "
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>

            <div class="text-xs text-muted-foreground">
                Total tersimpan:
                <span class="font-medium text-foreground">{{
                    counts.all
                }}</span>
                chat ·
                <span class="font-medium text-foreground">{{
                    counts.messages_total
                }}</span>
                pesan
            </div>
        </div>

        <!-- Selected Conversation Quick Template & Control Bar -->
        <div
            v-if="selectedConversation"
            class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-card px-3 py-2"
        >
            <!-- Quick Template Replies -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-xs font-medium text-muted-foreground">
                    Template Cepat:
                </span>

                <Button
                    size="sm"
                    variant="outline"
                    class="h-7 border-emerald-500/30 bg-emerald-500/10 text-xs text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-300"
                    :disabled="isSendingTemplate"
                    :title="firstReplyPreview"
                    @click="sendQuickTemplate('first')"
                >
                    <MessageSquarePlus class="h-3.5 w-3.5" />
                    Balasan Pertama
                </Button>

                <Button
                    size="sm"
                    variant="outline"
                    class="h-7 text-xs"
                    :disabled="isSendingTemplate"
                    :title="lastReplyPreview"
                    @click="sendQuickTemplate('last')"
                >
                    <Send class="h-3.5 w-3.5" />
                    Balasan Terakhir
                </Button>

                <Button
                    v-if="selectedConversation.status !== 'closed'"
                    size="sm"
                    variant="secondary"
                    class="h-7 text-xs"
                    :disabled="isSendingTemplate || isUpdatingStatus"
                    :title="`${lastReplyPreview} (lalu tutup sesi)`"
                    @click="sendQuickTemplate('last', true)"
                >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    Balasan Terakhir &amp; Selesaikan
                </Button>
            </div>

            <!-- Status & Delete Actions -->
            <div class="flex flex-wrap items-center gap-1.5">
                <Button
                    v-if="selectedConversation.status !== 'cs_active'"
                    size="sm"
                    variant="outline"
                    class="h-7 text-xs"
                    :disabled="isUpdatingStatus"
                    @click="changeStatus('cs_active')"
                >
                    <Headphones class="h-3.5 w-3.5" />
                    {{
                        selectedConversation.status === 'closed'
                            ? 'Buka Kembali'
                            : 'Ambil Alih CS'
                    }}
                </Button>

                <Button
                    v-if="
                        selectedConversation.status === 'waiting_cs' ||
                        selectedConversation.status === 'cs_active'
                    "
                    size="sm"
                    variant="outline"
                    class="h-7 text-xs"
                    :disabled="isUpdatingStatus"
                    @click="changeStatus('ai')"
                >
                    <Bot class="h-3.5 w-3.5" />
                    Kembalikan ke AI
                </Button>

                <Button
                    v-if="selectedConversation.status !== 'closed'"
                    size="sm"
                    variant="outline"
                    class="h-7 text-xs"
                    :disabled="isUpdatingStatus"
                    @click="changeStatus('closed')"
                >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    Selesaikan
                </Button>

                <Button
                    size="sm"
                    variant="outline"
                    class="h-7 border-destructive/40 text-xs text-destructive hover:bg-destructive hover:text-destructive-foreground"
                    :disabled="isDeletingConversation"
                    @click="deleteSingleConversation()"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                    Hapus Chat
                </Button>
            </div>
        </div>

        <!-- Vue Advanced Chat Workspace -->
        <div
            class="overflow-hidden rounded-xl border border-border bg-card shadow-sm"
        >
            <vue-advanced-chat
                v-if="chatReady"
                :height="chatWorkspaceHeight"
                theme="dark"
                :currentUserId.prop="CURRENT_ADMIN_SENDER_ID"
                :roomId.prop="selectedRoomId"
                :rooms.prop="vacRooms"
                :roomsLoaded.prop="true"
                :loadFirstRoom.prop="false"
                :messages.prop="vacMessages"
                :messagesLoaded.prop="messagesLoaded"
                :menuActions.prop="vacMenuActions"
                :messageActions.prop="[]"
                :textMessages.prop="vacTextMessages"
                :usernameOptions.prop="vacUsernameOptions"
                :styles.prop="vacStyles"
                :showAddRoom.prop="false"
                :showFiles.prop="false"
                :showAudio.prop="false"
                :showEmojis.prop="true"
                :showReactionEmojis.prop="false"
                :showSearch.prop="true"
                :showSendIcon.prop="true"
                :roomInfoEnabled.prop="false"
                @fetch-messages="handleFetchMessages"
                @send-message="handleSendMessage"
                @menu-action-handler="handleMenuAction"
            />
            <div
                v-else
                class="flex h-[clamp(440px,calc(100dvh-16.5rem),760px)] items-center justify-center gap-2 bg-[#16191f] text-sm text-muted-foreground"
            >
                <RefreshCw class="h-4 w-4 animate-spin" />
                <span>Memuat ruang obrolan...</span>
            </div>
        </div>

        <!-- Modal Pengaturan Template Balasan Pertama & Terakhir -->
        <Dialog
            :open="isTemplateModalOpen"
            @update:open="isTemplateModalOpen = $event"
        >
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Template Balasan Live Chat CS</DialogTitle>
                    <DialogDescription>
                        Atur pesan pembuka (balasan pertama) dan pesan penutup
                        (balasan terakhir) untuk mempercepat pelayanan CS.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-5 py-1">
                    <!-- Placeholder Chips -->
                    <div
                        class="rounded-lg border border-border bg-muted/40 p-3"
                    >
                        <p class="mb-2 text-xs font-medium text-foreground">
                            Variabel dinamis (klik untuk menyisipkan ke kolom
                            aktif):
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="(label, token) in templates.placeholders"
                                :key="token"
                                type="button"
                                class="inline-flex items-center gap-1 rounded-md border border-border bg-background px-2 py-1 text-xs transition hover:border-primary hover:text-primary"
                                @click="insertPlaceholder(token)"
                            >
                                <code class="font-mono font-semibold">{{
                                    token
                                }}</code>
                                <span class="text-muted-foreground"
                                    >· {{ label }}</span
                                >
                            </button>
                        </div>
                    </div>

                    <!-- First Reply Template -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="cs_first_reply_template">
                                Template Balasan Pertama (Pembuka)
                            </Label>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                @click="resetTemplateField('first_reply')"
                            >
                                <RotateCcw class="h-3 w-3" />
                                Reset Default
                            </button>
                        </div>

                        <Textarea
                            id="cs_first_reply_template"
                            v-model="templateForm.first_reply"
                            rows="4"
                            maxlength="2000"
                            placeholder="Tulis template sapaan pertama saat CS mulai membalas..."
                            @focus="activeTemplateField = 'first_reply'"
                        />

                        <div
                            class="rounded-md border border-border/70 bg-muted/30 px-3 py-2 text-xs text-muted-foreground"
                        >
                            <span class="font-medium text-foreground"
                                >Pratinjau:</span
                            >
                            {{ previewTemplate(templateForm.first_reply) }}
                        </div>

                        <div class="flex items-center gap-2 pt-0.5">
                            <Checkbox
                                id="auto_send_first_reply"
                                :model-value="
                                    templateForm.auto_send_first_reply
                                "
                                @update:model-value="
                                    templateForm.auto_send_first_reply =
                                        Boolean($event)
                                "
                            />
                            <Label
                                for="auto_send_first_reply"
                                class="cursor-pointer text-xs font-normal text-muted-foreground"
                            >
                                Kirim otomatis saat menekan tombol
                                <strong class="text-foreground"
                                    >Ambil Alih CS</strong
                                >
                            </Label>
                        </div>
                    </div>

                    <!-- Last Reply Template -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="cs_last_reply_template">
                                Template Balasan Terakhir (Penutup)
                            </Label>
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                                @click="resetTemplateField('last_reply')"
                            >
                                <RotateCcw class="h-3 w-3" />
                                Reset Default
                            </button>
                        </div>

                        <Textarea
                            id="cs_last_reply_template"
                            v-model="templateForm.last_reply"
                            rows="4"
                            maxlength="2000"
                            placeholder="Tulis template pesan penutup sebelum menyelesaikan sesi..."
                            @focus="activeTemplateField = 'last_reply'"
                        />

                        <div
                            class="rounded-md border border-border/70 bg-muted/30 px-3 py-2 text-xs text-muted-foreground"
                        >
                            <span class="font-medium text-foreground"
                                >Pratinjau:</span
                            >
                            {{ previewTemplate(templateForm.last_reply) }}
                        </div>

                        <div class="flex items-center gap-2 pt-0.5">
                            <Checkbox
                                id="auto_send_last_reply"
                                :model-value="templateForm.auto_send_last_reply"
                                @update:model-value="
                                    templateForm.auto_send_last_reply =
                                        Boolean($event)
                                "
                            />
                            <Label
                                for="auto_send_last_reply"
                                class="cursor-pointer text-xs font-normal text-muted-foreground"
                            >
                                Kirim otomatis saat menekan tombol
                                <strong class="text-foreground"
                                    >Selesaikan</strong
                                >
                            </Label>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="isSavingTemplates"
                        @click="isTemplateModalOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        :disabled="isSavingTemplates"
                        @click="saveTemplates"
                    >
                        {{
                            isSavingTemplates
                                ? 'Menyimpan...'
                                : 'Simpan Template'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Modal Bersihkan Riwayat Chat -->
        <Dialog
            :open="isPurgeModalOpen"
            @update:open="isPurgeModalOpen = $event"
        >
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Bersihkan Riwayat Live Chat</DialogTitle>
                    <DialogDescription>
                        Hapus riwayat percakapan yang tidak diperlukan agar
                        ukuran tabel chat di database tetap ringan.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-1">
                    <!-- Storage Summary -->
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div
                            class="rounded-lg border border-border bg-muted/30 p-2.5 text-center"
                        >
                            <div
                                class="text-base font-semibold text-foreground"
                            >
                                {{ counts.all }}
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Total Chat
                            </div>
                        </div>
                        <div
                            class="rounded-lg border border-border bg-muted/30 p-2.5 text-center"
                        >
                            <div
                                class="text-base font-semibold text-foreground"
                            >
                                {{ counts.messages_total }}
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Total Pesan
                            </div>
                        </div>
                        <div
                            class="rounded-lg border border-border bg-muted/30 p-2.5 text-center"
                        >
                            <div
                                class="text-base font-semibold text-foreground"
                            >
                                {{ counts.closed }}
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Chat Selesai
                            </div>
                        </div>
                        <div
                            class="rounded-lg border border-border bg-muted/30 p-2.5 text-center"
                        >
                            <div
                                class="text-base font-semibold text-foreground"
                            >
                                {{ counts.ai }}
                            </div>
                            <div class="text-[11px] text-muted-foreground">
                                Chat AI
                            </div>
                        </div>
                    </div>

                    <!-- Scope Options -->
                    <div class="space-y-2">
                        <Label>Pilih cakupan riwayat yang akan dihapus</Label>

                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-3 rounded-lg border p-3 text-left transition"
                            :class="
                                purgeScope === 'closed'
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/40'
                            "
                            @click="purgeScope = 'closed'"
                        >
                            <div>
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    Hapus semua chat Selesai
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    Menghapus percakapan berstatus selesai tanpa
                                    mengganggu antrean CS aktif.
                                </div>
                            </div>
                            <Badge variant="secondary">
                                {{ counts.closed }} chat
                            </Badge>
                        </button>

                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-3 rounded-lg border p-3 text-left transition"
                            :class="
                                purgeScope === 'ai'
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/40'
                            "
                            @click="purgeScope = 'ai'"
                        >
                            <div>
                                <div
                                    class="text-sm font-medium text-foreground"
                                >
                                    Hapus semua chat AI
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    Menghapus riwayat tanya-jawab otomatis AI
                                    yang tidak dieskalasi ke CS.
                                </div>
                            </div>
                            <Badge variant="secondary">
                                {{ counts.ai }} chat
                            </Badge>
                        </button>

                        <div
                            class="rounded-lg border p-3 transition"
                            :class="
                                purgeScope === 'older_than'
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/40'
                            "
                        >
                            <button
                                type="button"
                                class="flex w-full items-start justify-between gap-3 text-left"
                                @click="purgeScope = 'older_than'"
                            >
                                <div>
                                    <div
                                        class="text-sm font-medium text-foreground"
                                    >
                                        Hapus riwayat lebih lama dari X hari
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        Cocok untuk pembersihan rutin berkala
                                        berdasarkan aktivitas terakhir.
                                    </div>
                                </div>
                            </button>

                            <div
                                v-if="purgeScope === 'older_than'"
                                class="mt-3 space-y-2.5 border-t border-border/60 pt-3"
                            >
                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <button
                                        v-for="days in purgeDayPresets"
                                        :key="days"
                                        type="button"
                                        class="rounded-md border px-2.5 py-1 text-xs font-medium transition"
                                        :class="
                                            purgeOlderThanDays === days
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'border-border bg-background text-muted-foreground hover:text-foreground'
                                        "
                                        @click="purgeOlderThanDays = days"
                                    >
                                        &gt; {{ days }} hari
                                    </button>
                                    <div class="flex items-center gap-1.5 pl-1">
                                        <Input
                                            v-model.number="purgeOlderThanDays"
                                            type="number"
                                            min="1"
                                            max="3650"
                                            class="h-7 w-20 text-xs"
                                        />
                                        <span
                                            class="text-xs text-muted-foreground"
                                            >hari</span
                                        >
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <Checkbox
                                        id="purge_include_active"
                                        :model-value="purgeIncludeActive"
                                        @update:model-value="
                                            purgeIncludeActive = Boolean($event)
                                        "
                                    />
                                    <Label
                                        for="purge_include_active"
                                        class="cursor-pointer text-xs font-normal text-muted-foreground"
                                    >
                                        Sertakan juga chat berstatus Menunggu CS
                                        &amp; CS Aktif
                                    </Label>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-3 rounded-lg border p-3 text-left transition"
                            :class="
                                purgeScope === 'all'
                                    ? 'border-destructive bg-destructive/10'
                                    : 'border-border hover:bg-muted/40'
                            "
                            @click="purgeScope = 'all'"
                        >
                            <div>
                                <div
                                    class="text-sm font-medium text-destructive"
                                >
                                    Hapus semua riwayat chat
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    Mengosongkan seluruh tabel percakapan dan
                                    pesan live chat termasuk yang sedang aktif.
                                </div>
                            </div>
                            <Badge variant="destructive">
                                {{ counts.all }} chat
                            </Badge>
                        </button>
                    </div>

                    <!-- Destructive Warning -->
                    <div
                        class="flex items-start gap-2.5 rounded-lg border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-700 dark:text-amber-300"
                    >
                        <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            Penghapusan bersifat permanen dan tidak dapat
                            dibatalkan. Seluruh isi pesan dari percakapan yang
                            terpilih akan ikut dihapus dari database.
                        </span>
                    </div>

                    <div
                        v-if="requiresExtraPurgeConfirmation"
                        class="flex items-center gap-2 rounded-lg border border-destructive/40 bg-destructive/5 p-3"
                    >
                        <Checkbox
                            id="purge_confirm_checked"
                            :model-value="purgeConfirmChecked"
                            @update:model-value="
                                purgeConfirmChecked = Boolean($event)
                            "
                        />
                        <Label
                            for="purge_confirm_checked"
                            class="cursor-pointer text-xs font-medium text-destructive"
                        >
                            Saya paham tindakan ini akan menghapus riwayat
                            termasuk chat CS yang masih aktif secara permanen.
                        </Label>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="isPurging"
                        @click="isPurgeModalOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="!canSubmitPurge"
                        @click="executePurgeHistory"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        {{
                            isPurging
                                ? 'Menghapus...'
                                : 'Hapus Riwayat Permanen'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
