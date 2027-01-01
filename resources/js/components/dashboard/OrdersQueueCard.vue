<script setup lang="ts">
import {
    show as showGift,
    validatePaymentView,
} from '@/actions/App/Http/Controllers/Cms/Order/GiftOrderController';
import { show as showTopupManual } from '@/actions/App/Http/Controllers/Cms/Order/ManualTopupOrderController';
import { Button } from '@/components/ui/button';
import type { OrderDataItem } from '@/types/cms/main';
import { Link } from '@inertiajs/vue3';
import { ModalLink } from '@inertiaui/modal-vue';
import dayjs from 'dayjs';
import { CheckCircle, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatIdr, type QueueTab } from './types';

const props = defineProps<{
    activeTab: QueueTab;
    ordersPaymentReview: OrderDataItem[];
    ordersWaiting: OrderDataItem[];
    ordersNotProcessed: OrderDataItem[];
}>();

const emit = defineEmits<{
    (e: 'update:activeTab', tab: QueueTab): void;
}>();

const searchQuery = ref('');

const tabs = computed(() => [
    {
        id: 'review' as const,
        label: 'Tinjauan Pembayaran',
        count: props.ordersPaymentReview.length,
    },
    {
        id: 'waiting' as const,
        label: 'Menunggu 7 Hari',
        count: props.ordersWaiting.length,
    },
    {
        id: 'notProcessed' as const,
        label: 'Belum Diproses',
        count: props.ordersNotProcessed.length,
    },
]);

const activeTabIndex = computed(() =>
    Math.max(
        0,
        tabs.value.findIndex((item) => item.id === props.activeTab),
    ),
);

function selectTab(tab: QueueTab): void {
    emit('update:activeTab', tab);
    searchQuery.value = '';
}

function matchesSearch(fields: Array<string | null | undefined>): boolean {
    const query = searchQuery.value.trim().toLowerCase();

    if (!query) {
        return true;
    }

    return fields.some((field) => field?.toLowerCase().includes(query));
}

const filteredPaymentReview = computed(() =>
    props.ordersPaymentReview.filter((order) =>
        matchesSearch([
            order.reference,
            order.user?.name,
            order.brand?.name,
            order.product?.name,
            order.payment?.channel,
        ]),
    ),
);

const filteredWaiting = computed(() =>
    props.ordersWaiting.filter((order) =>
        matchesSearch([
            order.reference,
            order.brand?.name,
            order.product?.name,
            order.submited?.account_id,
            order.submited?.server_id,
        ]),
    ),
);

const filteredNotProcessed = computed(() =>
    props.ordersNotProcessed.filter((order) =>
        matchesSearch([
            order.reference,
            order.brand?.name,
            order.product?.name,
        ]),
    ),
);

function brandInitials(name?: string | null): string {
    if (!name) {
        return 'GG';
    }

    const words = name.trim().split(/\s+/).filter(Boolean);

    if (words.length >= 2) {
        return `${words[0][0] ?? ''}${words[1][0] ?? ''}`.toUpperCase();
    }

    return name.slice(0, 2).toUpperCase();
}

interface CountdownMeta {
    ready: boolean;
    label: string;
    progress: number;
    dayText: string;
}

function countdownMeta(timestamp?: string | null): CountdownMeta | null {
    if (!timestamp) {
        return null;
    }

    const readyDate = dayjs(timestamp).add(7, 'day');
    const diffMs = readyDate.diff(dayjs());
    const totalMs = 7 * 24 * 60 * 60 * 1000;

    if (diffMs <= 0) {
        return {
            ready: true,
            label: 'SIAP',
            progress: 100,
            dayText: '7/7 hari',
        };
    }

    const days = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    const hours = Math.floor(
        (diffMs % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60),
    );
    const elapsedRatio = Math.max(0, Math.min(1, (totalMs - diffMs) / totalMs));
    const currentDay = Math.min(7, Math.max(1, Math.ceil(elapsedRatio * 7)));

    return {
        ready: false,
        label: `${days} hari ${hours} jam`,
        progress: Math.max(8, Math.round(elapsedRatio * 100)),
        dayText: `${currentDay}/7 hari`,
    };
}

function paymentStatusLabel(status: number): string {
    if (status === 2) {
        return 'Lunas';
    }

    if (status === 0) {
        return 'Menunggu';
    }

    return 'Gagal';
}
</script>

<template>
    <section aria-label="Antrean pesanan aktif" class="space-y-3">
        <!-- Controls row: Sliding Segmented Tabs + Pill Search -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="hide-scrollbar max-w-full overflow-x-auto pb-0.5">
                <div
                    class="seg-control min-w-max text-xs"
                    role="tablist"
                    aria-label="Antrean pesanan"
                >
                    <span
                        class="seg-pill-wrap"
                        style="width: calc((100% - 6px) / 3)"
                        aria-hidden="true"
                    >
                        <span
                            class="seg-pill"
                            :style="{
                                transform: `translateX(${activeTabIndex * 100}%)`,
                            }"
                        />
                    </span>

                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === tab.id"
                        class="relative z-[1] inline-flex h-8 cursor-pointer items-center justify-center gap-1.5 px-2.5 text-xs font-semibold whitespace-nowrap transition-colors sm:px-3.5"
                        :class="
                            activeTab === tab.id
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="selectTab(tab.id)"
                    >
                        <span>{{ tab.label }}</span>
                        <span
                            class="rounded-full px-1.5 py-0.5 text-[11px] leading-none tabular-nums"
                            :class="
                                activeTab === tab.id
                                    ? 'bg-primary/20 text-primary'
                                    : 'bg-secondary/80 text-muted-foreground'
                            "
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>
            </div>

            <div class="relative w-full sm:w-64">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari referensi atau produk"
                    aria-label="Cari pesanan"
                    class="w-full rounded-full border border-border bg-background py-2 pr-3.5 pl-9 text-xs text-foreground placeholder:text-muted-foreground focus-visible:outline-2 focus-visible:outline-primary"
                />
            </div>
        </div>

        <!-- Table Pane -->
        <div
            class="overflow-hidden rounded-[20px] border border-border bg-card"
        >
            <div class="overflow-x-auto">
                <!-- Tab 1: Tinjauan Pembayaran -->
                <table
                    v-if="activeTab === 'review'"
                    class="w-full min-w-[580px] border-collapse text-left"
                >
                    <thead>
                        <tr
                            class="bg-background/70 text-xs text-muted-foreground"
                        >
                            <th class="py-3 pr-3 pl-5 font-semibold">
                                Referensi
                            </th>
                            <th class="px-3 py-3 font-semibold">Produk</th>
                            <th class="px-3 py-3 font-semibold">Metode</th>
                            <th class="px-3 py-3 text-right font-semibold">
                                Nominal
                            </th>
                            <th class="py-3 pr-5 pl-3 text-right font-semibold">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="order in filteredPaymentReview"
                            :key="order.id"
                            class="border-t border-border/70 transition-colors hover:bg-secondary/40"
                        >
                            <td class="h-[54px] py-2 pr-3 pl-5">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary/15 text-xs font-bold text-primary"
                                    >
                                        {{ brandInitials(order.brand?.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div
                                            class="text-xs font-semibold text-foreground"
                                        >
                                            {{ order.reference }}
                                        </div>
                                        <div
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ order.user?.name || order.name }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <div
                                    class="text-xs font-medium text-foreground"
                                >
                                    {{ order.product?.name || '-' }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ order.brand?.name || '-' }}
                                </div>
                            </td>
                            <td class="px-3 py-2">
                                <span
                                    class="inline-flex items-center rounded-full bg-secondary px-2.5 py-0.5 text-xs text-foreground"
                                >
                                    {{
                                        order.payment?.channel ||
                                        'Transfer Manual'
                                    }}
                                </span>
                            </td>
                            <td
                                class="px-3 py-2 text-right text-xs font-semibold text-foreground tabular-nums"
                            >
                                {{ formatIdr(order.payment?.amount || 0) }}
                            </td>
                            <td class="py-2 pr-5 pl-3 text-right">
                                <ModalLink
                                    :href="
                                        validatePaymentView({
                                            order: order.reference,
                                        }).url
                                    "
                                    slideover
                                >
                                    <Button
                                        variant="default"
                                        size="sm"
                                        class="rounded-full"
                                        title="Validasi Pembayaran"
                                    >
                                        <CheckCircle class="mr-1 h-3.5 w-3.5" />
                                        Validasi
                                    </Button>
                                </ModalLink>
                            </td>
                        </tr>
                        <tr v-if="filteredPaymentReview.length === 0">
                            <td
                                colspan="5"
                                class="py-10 text-center text-xs text-muted-foreground"
                            >
                                {{
                                    searchQuery.trim()
                                        ? 'Referensi tidak ditemukan.'
                                        : 'Tidak ada pesanan yang menunggu tinjauan.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Tab 2: Sedang Diproses (Menunggu 7 Hari) -->
                <table
                    v-else-if="activeTab === 'waiting'"
                    class="w-full min-w-[560px] border-collapse text-left"
                >
                    <thead>
                        <tr
                            class="bg-background/70 text-xs text-muted-foreground"
                        >
                            <th class="py-3 pr-3 pl-5 font-semibold">
                                Referensi
                            </th>
                            <th class="px-3 py-3 font-semibold">
                                Akun &amp; Server
                            </th>
                            <th class="px-3 py-3 font-semibold">
                                Hitung Mundur
                            </th>
                            <th class="py-3 pr-5 pl-3 text-right font-semibold">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="order in filteredWaiting"
                            :key="order.id"
                            class="border-t border-border/70 transition-colors hover:bg-secondary/40"
                        >
                            <td class="h-[54px] py-2 pr-3 pl-5">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary/15 text-xs font-bold text-primary"
                                    >
                                        {{ brandInitials(order.brand?.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div
                                            class="text-xs font-semibold text-foreground"
                                        >
                                            {{ order.reference }}
                                        </div>
                                        <div
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{
                                                order.product?.name ||
                                                order.brand?.name ||
                                                '-'
                                            }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td
                                class="px-3 py-2 text-xs text-foreground tabular-nums"
                            >
                                {{ order.submited?.account_id || '-' }}
                                <span
                                    v-if="order.submited?.server_id"
                                    class="text-muted-foreground"
                                >
                                    ({{ order.submited.server_id }})
                                </span>
                            </td>
                            <td class="min-w-[180px] px-3 py-2">
                                <template
                                    v-if="
                                        countdownMeta(
                                            order.submited
                                                ?.user_confirm_friend_timestamp,
                                        )
                                    "
                                >
                                    <div
                                        class="mb-1 flex items-center justify-between gap-2"
                                    >
                                        <span
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold tabular-nums"
                                            :class="
                                                countdownMeta(
                                                    order.submited
                                                        ?.user_confirm_friend_timestamp,
                                                )?.ready
                                                    ? 'text-green-400'
                                                    : 'text-orange-400'
                                            "
                                        >
                                            <span
                                                class="h-2 w-2 rounded-full"
                                                :class="
                                                    countdownMeta(
                                                        order.submited
                                                            ?.user_confirm_friend_timestamp,
                                                    )?.ready
                                                        ? 'bg-green-500'
                                                        : 'bg-orange-500'
                                                "
                                            />
                                            {{
                                                countdownMeta(
                                                    order.submited
                                                        ?.user_confirm_friend_timestamp,
                                                )?.label
                                            }}
                                        </span>
                                        <span
                                            class="text-xs text-muted-foreground tabular-nums"
                                        >
                                            {{
                                                countdownMeta(
                                                    order.submited
                                                        ?.user_confirm_friend_timestamp,
                                                )?.dayText
                                            }}
                                        </span>
                                    </div>
                                    <div
                                        class="h-1.5 w-full overflow-hidden rounded-full bg-background"
                                    >
                                        <div
                                            class="h-full rounded-full"
                                            :class="
                                                countdownMeta(
                                                    order.submited
                                                        ?.user_confirm_friend_timestamp,
                                                )?.ready
                                                    ? 'bg-green-500'
                                                    : 'bg-orange-500'
                                            "
                                            :style="{
                                                width: `${countdownMeta(order.submited?.user_confirm_friend_timestamp)?.progress ?? 0}%`,
                                            }"
                                        />
                                    </div>
                                </template>
                            </td>
                            <td class="py-2 pr-5 pl-3 text-right">
                                <Link
                                    :href="
                                        showGift({ order: order.reference }).url
                                    "
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="rounded-full"
                                    >
                                        Lihat
                                    </Button>
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="filteredWaiting.length === 0">
                            <td
                                colspan="4"
                                class="py-10 text-center text-xs text-muted-foreground"
                            >
                                {{
                                    searchQuery.trim()
                                        ? 'Referensi tidak ditemukan.'
                                        : 'Tidak ada pesanan dalam masa tunggu.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Tab 3: Belum Diproses -->
                <table
                    v-else
                    class="w-full min-w-[520px] border-collapse text-left"
                >
                    <thead>
                        <tr
                            class="bg-background/70 text-xs text-muted-foreground"
                        >
                            <th class="py-3 pr-3 pl-5 font-semibold">
                                Referensi
                            </th>
                            <th class="px-3 py-3 font-semibold">Produk</th>
                            <th class="px-3 py-3 font-semibold">Status</th>
                            <th class="py-3 pr-5 pl-3 text-right font-semibold">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="order in filteredNotProcessed"
                            :key="order.id"
                            class="border-t border-border/70 transition-colors hover:bg-secondary/40"
                        >
                            <td class="h-[54px] py-2 pr-3 pl-5">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary/15 text-xs font-bold text-primary"
                                    >
                                        {{ brandInitials(order.brand?.name) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div
                                            class="text-xs font-semibold text-foreground"
                                        >
                                            {{ order.reference }}
                                        </div>
                                        <div
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ order.brand?.name || '-' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2 text-xs text-foreground">
                                {{ order.product?.name || '-' }}
                            </td>
                            <td class="px-3 py-2">
                                <span
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-foreground"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full"
                                        :class="
                                            order.payment_status === 2
                                                ? 'bg-primary'
                                                : order.payment_status === 0
                                                  ? 'bg-orange-500'
                                                  : 'bg-destructive'
                                        "
                                    />
                                    {{
                                        paymentStatusLabel(order.payment_status)
                                    }}
                                </span>
                            </td>
                            <td class="py-2 pr-5 pl-3 text-right">
                                <Link
                                    :href="
                                        (order.product?.provider === 'gift'
                                            ? showGift(order.reference)
                                            : showTopupManual(order.reference)
                                        ).url
                                    "
                                >
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="rounded-full"
                                    >
                                        Proses
                                    </Button>
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="filteredNotProcessed.length === 0">
                            <td
                                colspan="4"
                                class="py-10 text-center text-xs text-muted-foreground"
                            >
                                {{
                                    searchQuery.trim()
                                        ? 'Referensi tidak ditemukan.'
                                        : 'Tidak ada pesanan yang menunggu diproses.'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>

<style scoped>
.seg-control {
    position: relative;
    display: inline-grid;
    grid-auto-flow: column;
    grid-auto-columns: 1fr;
    border-radius: 999px;
    padding: 3px;
    background-color: var(--background);
    border: 1px solid var(--border);
}

.seg-pill-wrap {
    pointer-events: none;
    position: absolute;
    inset-block: 3px;
    left: 3px;
}

.seg-pill {
    display: block;
    height: 100%;
    border-radius: 999px;
    background-color: var(--secondary);
    border: 1px solid color-mix(in srgb, var(--border) 80%, var(--foreground));
    transition: transform 340ms cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
