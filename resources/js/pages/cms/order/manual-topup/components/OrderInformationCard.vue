<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { formatCurrency } from '@/lib/utils';
import { OrderDataItem } from '@/types/cms/main';

defineProps<{
    order: OrderDataItem;
    mlAccountNickname?: string;
}>();
</script>

<template>
    <Card class="p-4 sm:p-6">
        <h2 class="mb-4 text-base font-semibold sm:text-lg">
            Informasi Pesanan
        </h2>

        <div class="mb-4 flex flex-col items-start gap-3 sm:flex-row sm:gap-4">
            <img
                v-if="order?.product?.image"
                :src="order.product.image"
                :alt="order.product.name"
                class="h-20 w-20 shrink-0 rounded-lg object-cover sm:h-24 sm:w-24"
            />
            <div class="min-w-0 flex-1">
                <p class="text-xs text-muted-foreground uppercase">
                    {{ order?.brand?.name }}
                </p>
                <h3 class="text-lg font-bold break-words sm:text-xl">
                    {{ order?.product?.name }}
                </h3>
                <p class="mt-2 text-xl font-bold text-primary sm:text-2xl">
                    {{ formatCurrency(order.total_amount) }}
                </p>
                <div v-if="order.discount_amount > 0" class="mt-1">
                    <p class="text-sm font-medium text-green-600">
                        Diskon: -{{ formatCurrency(order.discount_amount) }}
                    </p>
                    <p
                        v-if="order.voucher_use?.voucher?.code"
                        class="text-xs text-muted-foreground"
                    >
                        Voucher: {{ order.voucher_use.voucher.code }}
                    </p>
                </div>
            </div>
        </div>

        <Separator class="my-4" />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="min-w-0">
                <Label class="text-muted-foreground">ID Akun / Server</Label>
                <p class="font-mono font-medium break-all">
                    {{ order.submited?.account_id || '-' }}
                    {{
                        order.submited?.server_id
                            ? `/ ${order.submited.server_id}`
                            : ''
                    }}
                </p>
                <p
                    v-if="mlAccountNickname"
                    class="mt-1 text-sm font-semibold break-words text-primary"
                >
                    {{ mlAccountNickname }}
                </p>
            </div>
            <div class="min-w-0">
                <Label class="text-muted-foreground">Pelanggan</Label>
                <p class="font-medium break-words">{{ order.name }}</p>
                <p class="text-sm break-all text-muted-foreground">
                    {{ order.phone }}
                </p>
            </div>
        </div>
    </Card>
</template>
