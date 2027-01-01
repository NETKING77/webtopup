<script setup lang="ts">
import { Card } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { useLocale } from '@/composables/useLocale';
import { OrderDataItem } from '@/types/cms/main';
import dayjs from 'dayjs';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Gift,
    UserPlus,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    order: OrderDataItem;
}>();

const { locale, t } = useLocale();

// Helper to check if it's a gift order based on data presence
const isGiftOrder = computed(() => {
    return props.order.product?.provider === 'gift';
});

// Logic for Gift Order
const userConfirmFriendAt = computed(() => {
    return props.order.submited?.user_confirm_friend_timestamp
        ? dayjs(props.order.submited.user_confirm_friend_timestamp)
        : null;
});

const countdownEndDate = computed(() => {
    return userConfirmFriendAt.value?.add(7, 'day') || null;
});

const isReadyToSend = computed(() => {
    if (!countdownEndDate.value) return false;
    return countdownEndDate.value.diff(dayjs()) <= 0;
});

const countdownRemaining = computed(() => {
    if (!countdownEndDate.value) return null;
    const now = dayjs();
    const diff = countdownEndDate.value.diff(now);
    if (diff <= 0) return t('transaction.readyToSend');

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));

    return t('transaction.countdownFormat', { days, hours, minutes });
});

// Check specific flags
const adminAddedFriend = computed(() => props.order.submited?.admin_add_friend);
const userConfirmedFriend = computed(
    () => props.order.submited?.user_confirm_friend,
);
const giftSent = computed(() => props.order.submited?.gift_send);
</script>

<template>
    <Card class="p-4 sm:p-6">
        <h2
            class="mb-4 flex items-center text-base font-bold sm:mb-6 sm:text-lg"
        >
            <Gift class="mr-2 h-5 w-5 shrink-0" />
            {{ t('transaction.deliveryStatusTitle') }}
        </h2>

        <div class="space-y-6">
            <!-- GIFT ORDER SPECIFIC UI -->
            <template v-if="isGiftOrder">
                <!-- Admin IGN -->
                <div v-if="order.submited?.admin_account_ign">
                    <Label class="mb-2 block text-muted-foreground">{{
                        t('transaction.adminIgn')
                    }}</Label>
                    <div class="font-medium">
                        {{ order.submited.admin_account_ign }}
                    </div>
                </div>

                <Separator v-if="order.submited?.admin_account_ign" />

                <!-- Friendship Verification Status -->
                <div>
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold">
                            {{ t('transaction.friendVerification') }}
                        </h3>
                        <CheckCircle2
                            v-if="adminAddedFriend && userConfirmedFriend"
                            class="h-5 w-5 text-green-500"
                        />
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <!-- Admin Sent Request -->
                        <div
                            class="rounded-lg border p-4"
                            :class="
                                adminAddedFriend
                                    ? 'border-green-500/50 bg-green-500/10'
                                    : 'border-border'
                            "
                        >
                            <div class="flex items-center gap-2">
                                <UserPlus
                                    class="h-4 w-4"
                                    :class="
                                        adminAddedFriend
                                            ? 'text-green-600'
                                            : 'text-muted-foreground'
                                    "
                                />
                                <span class="text-sm font-semibold">{{
                                    t('transaction.adminSentRequest')
                                }}</span>
                            </div>
                            <div
                                v-if="
                                    order.submited?.admin_add_friend_timestamp
                                "
                                class="mt-2 text-xs text-muted-foreground"
                            >
                                {{
                                    dayjs(
                                        order.submited
                                            .admin_add_friend_timestamp,
                                    )
                                        .locale(locale)
                                        .format('DD MMM YYYY, HH:mm')
                                }}
                            </div>
                            <div
                                v-if="order.submited?.admin_add_friend_proof"
                                class="mt-3"
                            >
                                <Label
                                    class="mb-1 block text-xs text-muted-foreground"
                                    >{{ t('transaction.proof') }}</Label
                                >
                                <img
                                    :src="order.submited.admin_add_friend_proof"
                                    class="aspect-video w-full rounded-lg bg-muted/30 object-contain"
                                    :alt="t('transaction.proof')"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                        </div>

                        <!-- User Accepted Request -->
                        <div
                            class="rounded-lg border p-4"
                            :class="
                                userConfirmedFriend
                                    ? 'border-green-500/50 bg-green-500/10'
                                    : 'border-border'
                            "
                        >
                            <div class="flex items-center gap-2">
                                <CheckCircle2
                                    class="h-4 w-4"
                                    :class="
                                        userConfirmedFriend
                                            ? 'text-green-600'
                                            : 'text-muted-foreground'
                                    "
                                />
                                <span class="text-sm font-semibold">{{
                                    t('transaction.userAcceptedRequest')
                                }}</span>
                            </div>
                            <div
                                v-if="
                                    order.submited
                                        ?.user_confirm_friend_timestamp
                                "
                                class="mt-2 text-xs text-muted-foreground"
                            >
                                {{
                                    dayjs(
                                        order.submited
                                            .user_confirm_friend_timestamp,
                                    )
                                        .locale(locale)
                                        .format('DD MMM YYYY, HH:mm')
                                }}
                            </div>
                            <div
                                v-if="order.submited?.user_confirm_friend_proof"
                                class="mt-3"
                            >
                                <Label
                                    class="mb-1 block text-xs text-muted-foreground"
                                    >{{ t('transaction.proof') }}</Label
                                >
                                <img
                                    :src="
                                        order.submited.user_confirm_friend_proof
                                    "
                                    class="aspect-video w-full rounded-lg bg-muted/30 object-contain"
                                    :alt="t('transaction.proof')"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <Separator />

                <!-- Countdown Timer -->
                <div
                    v-if="countdownEndDate && !giftSent"
                    class="rounded-lg border p-4"
                    :class="
                        isReadyToSend
                            ? 'border-green-500/50 bg-green-500/10'
                            : 'border-orange-500/50 bg-orange-500/10'
                    "
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex items-center gap-2">
                            <Clock class="h-5 w-5 shrink-0" />
                            <span class="font-semibold">{{
                                t('transaction.restrictionCountdown')
                            }}</span>
                        </div>
                        <span
                            class="font-mono text-base font-bold sm:text-lg"
                            :class="
                                isReadyToSend
                                    ? 'text-green-600'
                                    : 'text-orange-600'
                            "
                        >
                            {{ countdownRemaining }}
                        </span>
                    </div>
                    <div class="mt-2 text-xs text-muted-foreground">
                        <div class="flex flex-wrap justify-between gap-1">
                            <span
                                >{{ t('transaction.started') }}
                                {{
                                    userConfirmFriendAt
                                        ?.locale(locale)
                                        .format('DD MMM, HH:mm')
                                }}</span
                            >
                            <span
                                >{{ t('transaction.ends') }}
                                {{
                                    countdownEndDate
                                        .locale(locale)
                                        .format('DD MMM, HH:mm')
                                }}</span
                            >
                        </div>
                    </div>
                    <div v-if="isReadyToSend" class="mt-3 text-center">
                        <p class="text-sm font-bold text-green-600">
                            {{ t('transaction.waitingAdminGift') }}
                        </p>
                    </div>
                </div>
                <Separator v-if="countdownEndDate && !giftSent" />
            </template>

            <!-- COMMON / MANUAL TOPUP UI (Delivery Proof & Status) -->

            <!-- Final Delivery Proof -->
            <div v-if="order.submited?.gift_send_proof">
                <Label class="mb-2 block text-sm font-semibold">{{
                    t('transaction.deliveryProof')
                }}</Label>
                <img
                    :src="order.submited.gift_send_proof"
                    class="aspect-video w-full rounded-lg bg-muted/30 object-contain"
                    :alt="t('transaction.deliveryProof')"
                    loading="lazy"
                    decoding="async"
                />
            </div>

            <!-- Status Indicators -->
            <div class="space-y-3">
                <div
                    v-if="order.submited?.dispute"
                    class="rounded-lg border border-yellow-500/50 bg-yellow-500/10 p-4"
                >
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="h-5 w-5 text-yellow-500" />
                        <span class="font-semibold text-yellow-500">{{
                            t('transaction.orderDisputeTitle')
                        }}</span>
                    </div>
                    <p class="mt-1 text-sm text-yellow-600">
                        {{ t('transaction.orderDisputeDesc') }}
                    </p>
                </div>

                <div
                    v-if="giftSent || order.submited?.done"
                    class="rounded-lg border border-green-500/50 bg-green-500/10 p-4"
                >
                    <div class="flex items-center gap-2">
                        <CheckCircle2 class="h-5 w-5 text-green-500" />
                        <span class="font-semibold text-green-500">
                            {{
                                isGiftOrder
                                    ? t('transaction.giftSentDone')
                                    : t('transaction.orderCompleted')
                            }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </Card>
</template>
