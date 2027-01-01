<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { useLocale } from '@/composables/useLocale';

defineProps<{
    status: number;
    type: 'payment' | 'topup';
}>();

const { t } = useLocale();

const getStatusColor = (status: number, type: 'payment' | 'topup') => {
    if (type === 'payment') {
        switch (status) {
            case 0:
                return 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20';
            case 2:
                return 'bg-green-500/10 text-green-500 border-green-500/20';
            case -1:
            case -2:
                return 'bg-red-500/10 text-red-500 border-red-500/20';
            default:
                return 'bg-gray-500/10 text-gray-500 border-gray-500/20';
        }
    } else {
        switch (status) {
            case 1:
                return 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20';
            case 2:
                return 'bg-green-500/10 text-green-500 border-green-500/20';
            case 3:
                return 'bg-red-500/10 text-red-500 border-red-500/20';
            default:
                return 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20';
        }
    }
};

const getStatusLabel = (status: number, type: string) => {
    if (type === 'payment') {
        switch (status) {
            case 0:
                return t('transaction.statusWaiting');
            case 2:
                return t('transaction.statusPaid');
            case -1:
                return t('transaction.statusCancelled');
            case -2:
                return t('transaction.statusExpired');
            default:
                return t('transaction.statusUnknown');
        }
    } else {
        switch (status) {
            case 1:
                return t('transaction.statusProcessing');
            case 2:
                return t('transaction.statusSuccess');
            case 3:
                return t('transaction.statusFailed');
            default:
                return t('transaction.statusWaiting');
        }
    }
};
</script>

<template>
    <Badge :class="getStatusColor(status, type)" variant="outline">
        {{ getStatusLabel(status, type) }}
    </Badge>
</template>
