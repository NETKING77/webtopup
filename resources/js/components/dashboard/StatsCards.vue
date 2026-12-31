<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AlertCircle, CheckCircle, Gift, Timer } from 'lucide-vue-next';
import { formatCurrency } from '@/lib/utils';

interface DashboardStats {
    notProcessed: number;
    waiting: number;
    ready: number;
    gifted: number;
    revenue: number;
    paymentReview: number;
}

defineProps<{
    stats: DashboardStats;
}>();
</script>

<template>
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium">
                    Total Pendapatan
                </CardTitle>
                <span class="font-bold text-muted-foreground">Rp</span>
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold">
                    {{ formatCurrency(stats.revenue) }}
                </div>
                <p class="text-xs text-muted-foreground">
                    Total dari pesanan yang sudah dibayar
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium">
                    Tinjauan Pembayaran
                </CardTitle>
                <AlertCircle class="h-4 w-4 text-orange-500" />
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold text-orange-600">
                    {{ stats.paymentReview }}
                </div>
                <p class="text-xs text-muted-foreground">
                    Pembayaran manual menunggu validasi
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium">
                    Belum Diproses
                </CardTitle>
                <AlertCircle class="h-4 w-4 text-muted-foreground" />
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold">
                    {{ stats.notProcessed }}
                </div>
                <p class="text-xs text-muted-foreground">
                    Pesanan menunggu permintaan pertemanan
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium"> Masa Tunggu </CardTitle>
                <Timer class="h-4 w-4 text-muted-foreground" />
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold">
                    {{ stats.waiting }}
                </div>
                <p class="text-xs text-muted-foreground">
                    Dalam masa hitung mundur 7 hari
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium">
                    Siap Kirim Gift
                </CardTitle>
                <Gift class="h-4 w-4 text-muted-foreground" />
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold text-green-600">
                    {{ stats.ready }}
                </div>
                <p class="text-xs text-muted-foreground">
                    Melewati 7 hari, siap dikirim
                </p>
            </CardContent>
        </Card>
        <Card>
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-2"
            >
                <CardTitle class="text-sm font-medium"> Terkirim </CardTitle>
                <CheckCircle class="h-4 w-4 text-muted-foreground" />
            </CardHeader>
            <CardContent>
                <div class="text-2xl font-bold">{{ stats.gifted }}</div>
                <p class="text-xs text-muted-foreground">
                    Pesanan berhasil diselesaikan
                </p>
            </CardContent>
        </Card>
    </div>
</template>
