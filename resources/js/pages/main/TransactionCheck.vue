<script setup lang="ts">
import { check } from '@/actions/App/Http/Controllers/Main/TransactionController';
import StatusBadge from '@/components/transaction/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMainLayout } from '@/composables/useMainLayout';
import { useSwal } from '@/composables/useSwal';
import MainLayout from '@/layouts/MainLayout.vue';
import { OrderDataItem } from '@/types/cms/main';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import dayjs from 'dayjs';

defineOptions({
    layout: MainLayout,
});

useMainLayout();

defineProps<{
    latestOrder: OrderDataItem[];
}>();

const form = useForm({
    reference: '',
});

const page = usePage();
const setting = page.props.setting;
const { toast } = useSwal();

const handleSearch = () => {
    if (!form.reference) {
        return;
    }

    form.get(check().url, {
        onError: () => {
            toast.fire({
                icon: 'error',
                title: 'Transaksi tidak ditemukan. Silakan periksa kembali nomor Invoice kamu.',
            });
        },
    });
};
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head>
            <title>Cek Transaksi</title>
            <component :is="'script'" type="application/ld+json">
                {{
                    JSON.stringify({
                        '@context': 'https://schema.org',
                        '@type': 'WebPage',
                        name: 'Cek Transaksi',
                        description: `Cek status transaksi top up game Anda di ${setting?.title}. Masukkan nomor transaksi untuk melihat detail pesanan Anda.`,
                        url: check().url,
                    })
                }}
            </component>
        </Head>

        <!-- Main Content -->
        <main
            class="mx-auto w-full max-w-4xl px-3 py-8 sm:px-4 sm:py-12 md:py-16"
        >
            <div class="text-center">
                <h1
                    class="mb-2 text-xl font-bold text-foreground sm:text-2xl md:text-3xl"
                >
                    Cek Invoice Kamu dengan Mudah dan Cepat
                </h1>
                <p
                    class="mb-6 text-sm text-muted-foreground sm:mb-8 sm:text-base"
                >
                    Lihat detail pembelian kamu menggunakan nomor Invoice.
                </p>

                <!-- Search Form -->
                <div
                    class="mb-8 rounded-lg border border-border/50 bg-card p-4 shadow-sm sm:p-6"
                >
                    <h2
                        class="mb-4 text-left text-sm font-semibold text-foreground"
                    >
                        Cari detail pembelian kamu disini!
                    </h2>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <Input
                            v-model="form.reference"
                            aria-label="Nomor Invoice atau Order ID"
                            placeholder="Masukkan Invoice / Order ID Kamu Disini (Contoh: TRX-20250907-00002)"
                            class="w-full sm:flex-1"
                            @keyup.enter="handleSearch"
                        />
                        <Button
                            class="w-full bg-primary hover:bg-primary/90 sm:w-auto"
                            @click="handleSearch"
                        >
                            Cek Invoice
                        </Button>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="mt-8 sm:mt-12">
                    <h2
                        class="mb-3 text-lg font-bold text-foreground sm:mb-4 sm:text-xl"
                    >
                        Transaksi Real-Time
                    </h2>
                    <p class="mb-4 text-xs text-muted-foreground sm:text-sm">
                        Berikut list Real-Time untuk pelanggan terbaru.
                    </p>

                    <div
                        class="overflow-x-auto rounded-lg border border-border/50 bg-card shadow-sm"
                    >
                        <table
                            class="w-full min-w-[640px] text-left text-xs sm:text-sm"
                        >
                            <thead class="border-b border-border/50 bg-muted">
                                <tr>
                                    <th
                                        class="px-4 py-3 font-semibold text-foreground"
                                    >
                                        Tanggal
                                    </th>
                                    <th
                                        class="px-4 py-3 font-semibold text-foreground"
                                    >
                                        Nomor Invoice
                                    </th>
                                    <th
                                        class="px-4 py-3 font-semibold text-foreground"
                                    >
                                        No. Identifikasi
                                    </th>
                                    <th
                                        class="px-4 py-3 font-semibold text-foreground"
                                    >
                                        Harga
                                    </th>
                                    <th
                                        class="px-4 py-3 font-semibold text-foreground"
                                    >
                                        Status Pembayaran
                                    </th>
                                    <th
                                        class="px-4 py-3 font-semibold text-foreground"
                                    >
                                        Status Topup / Gift
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/30">
                                <tr
                                    v-for="order in latestOrder"
                                    :key="order.id"
                                    class="hover:bg-muted/50"
                                >
                                    <td class="px-4 py-3 text-muted-foreground">
                                        {{
                                            dayjs(order.created_at)
                                                .locale('id')
                                                .format('DD MMM YYYY, HH:mm')
                                        }}
                                    </td>
                                    <td
                                        class="px-4 py-3 font-mono font-medium text-foreground"
                                    >
                                        {{ order.reference }}
                                    </td>
                                    <td class="px-4 py-3 text-muted-foreground">
                                        {{ order.submited.account_id }}
                                    </td>
                                    <td
                                        class="px-4 py-3 font-medium text-foreground"
                                    >
                                        {{ order.total_amount }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge
                                            :status="order.payment_status"
                                            type="payment"
                                        />
                                    </td>
                                    <td class="px-4 py-3">
                                        <div
                                            v-if="
                                                order.product?.provider ===
                                                'digiflazz'
                                            "
                                        >
                                            <StatusBadge
                                                :status="order.topup_status"
                                                type="topup"
                                            />
                                        </div>
                                        <div v-else>
                                            <span
                                                class="inline-flex w-fit items-center rounded-md px-2.5 py-1 text-xs font-semibold"
                                                :class="{
                                                    'border-green-500/20 bg-green-500/10 text-green-500':
                                                        order.submited
                                                            .gift_send,
                                                    'border-yellow-500/20 bg-yellow-500/10 text-yellow-500':
                                                        !order.submited
                                                            .gift_send,
                                                }"
                                            >
                                                {{
                                                    order.submited.gift_send
                                                        ? 'Sukses'
                                                        : 'Dalam Proses'
                                                }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
