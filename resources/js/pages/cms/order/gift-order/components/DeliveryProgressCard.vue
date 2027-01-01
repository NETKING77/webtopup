<script setup lang="ts">
import {
    notify,
    save,
} from '@/actions/App/Http/Controllers/Cms/Order/GiftOrderController';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { useSwal } from '@/composables/useSwal';
import { OrderDataItem } from '@/types/cms/main';
import { router, useForm } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Gift,
    Send,
    Upload,
    UserPlus,
} from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';

const props = defineProps<{
    order: OrderDataItem;
}>();

const { toast } = useSwal();

const adminIGNForm = useForm({
    admin_account_ign: props.order.submited?.admin_account_ign || '',
});

const adminAddFriendForm = useForm({
    admin_add_friend: props.order.submited?.admin_add_friend || false,
    admin_add_friend_timestamp:
        props.order.submited?.admin_add_friend_timestamp ||
        dayjs().format('YYYY-MM-DDTHH:mm'),
    admin_add_friend_proof: null as File | null,
});

const userAddFriendForm = useForm({
    user_confirm_friend: props.order.submited?.user_confirm_friend || false,
    user_confirm_friend_timestamp:
        props.order.submited?.user_confirm_friend_timestamp || null,
    user_confirm_friend_proof: null as File | null,
});

const giftSendForm = useForm({
    gift_send: props.order.submited?.gift_send || false,
    gift_send_proof: null as File | null,
});

const adminProofPreview = ref<string | null>(null);
const userProofPreview = ref<string | null>(null);
const giftProofPreview = ref<string | null>(null);

// Calculate countdown from user_confirm_friend_timestamp
const userConfirmFriendAt = computed(() => {
    return props.order.submited?.user_confirm_friend_timestamp
        ? dayjs(props.order.submited.user_confirm_friend_timestamp)
        : null;
});

const countdownEndDate = computed(() => {
    return userConfirmFriendAt.value?.add(7, 'day') || null;
});

const countdownRemaining = computed(() => {
    if (!countdownEndDate.value) return null;
    const now = dayjs();
    const diff = countdownEndDate.value.diff(now);
    if (diff <= 0) return 'SIAP DIKIRIM';

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));

    return `${days} hari ${hours} jam ${minutes} menit`;
});

const saveAdminIGN = () => {
    toast.fire({
        icon: 'success',
        title: 'IGN Admin berhasil disimpan!',
    });

    adminIGNForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const sendFriendRequestNotification = () => {
    router.put(
        notify({
            order: props.order.reference,
        }).url,
        {
            action: 'admin_add_friend',
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.fire({
                    icon: 'success',
                    title: 'Notifikasi permintaan pertemanan berhasil dikirim!',
                });
            },
        },
    );
};

const sendWaitNotification = () => {
    router.put(
        notify({
            order: props.order.reference,
        }).url,
        {
            action: 'user_confirm_friend',
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.fire({
                    icon: 'success',
                    title: 'Notifikasi tunggu 7 hari berhasil dikirim!',
                });
            },
        },
    );
};

const revokePreviewUrl = (url: string | null) => {
    if (url) {
        URL.revokeObjectURL(url);
    }
};

const handleAdminProofUpload = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (file) {
        adminAddFriendForm.admin_add_friend_proof = file;
        revokePreviewUrl(adminProofPreview.value);
        adminProofPreview.value = URL.createObjectURL(file);
    }

    adminAddFriendForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const handleUserProofUpload = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (file) {
        userAddFriendForm.user_confirm_friend_proof = file;
        revokePreviewUrl(userProofPreview.value);
        userProofPreview.value = URL.createObjectURL(file);
    }

    userAddFriendForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const handleGiftProofUpload = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (file) {
        giftSendForm.gift_send_proof = file;
        revokePreviewUrl(giftProofPreview.value);
        giftProofPreview.value = URL.createObjectURL(file);
    }

    giftSendForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

onUnmounted(() => {
    revokePreviewUrl(adminProofPreview.value);
    revokePreviewUrl(userProofPreview.value);
    revokePreviewUrl(giftProofPreview.value);
    adminProofPreview.value = null;
    userProofPreview.value = null;
    giftProofPreview.value = null;
});

const toggleAdminAddFriend = () => {
    adminAddFriendForm.admin_add_friend = !adminAddFriendForm.admin_add_friend;
    toast.fire({
        icon: 'success',
        title: adminAddFriendForm.admin_add_friend
            ? 'Permintaan pertemanan admin dikonfirmasi!'
            : 'Konfirmasi permintaan pertemanan admin dibatalkan',
    });

    adminAddFriendForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const toggleUserAddFriend = () => {
    userAddFriendForm.user_confirm_friend =
        !userAddFriendForm.user_confirm_friend;
    toast.fire({
        icon: 'success',
        title: userAddFriendForm.user_confirm_friend
            ? 'Penerimaan pertemanan pengguna dikonfirmasi!'
            : 'Konfirmasi penerimaan pertemanan pengguna dibatalkan',
    });

    userAddFriendForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const toggleGiftSend = () => {
    giftSendForm.gift_send = !giftSendForm.gift_send;
    toast.fire({
        icon: 'success',
        title: giftSendForm.gift_send
            ? 'Pengiriman gift dikonfirmasi!'
            : 'Konfirmasi pengiriman gift dibatalkan',
    });

    giftSendForm.put(
        save({
            order: props.order.reference,
        }).url,
        {
            preserveScroll: true,
        },
    );
};

const sendGiftCompletionNotification = () => {
    router.put(
        notify({
            order: props.order.reference,
        }).url,
        {
            action: 'gift_send',
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.fire({
                    icon: 'success',
                    title: 'Notifikasi penyelesaian gift berhasil dikirim!',
                });
            },
        },
    );
};

watch(
    () => adminAddFriendForm?.admin_add_friend_timestamp,
    (newVal) => {
        if (newVal) {
            adminAddFriendForm.put(
                save({
                    order: props.order.reference,
                }).url,
                {
                    preserveScroll: true,
                },
            );
        }
    },
);

watch(
    () => userAddFriendForm?.user_confirm_friend_timestamp,
    (newVal) => {
        if (newVal) {
            userAddFriendForm.put(
                save({
                    order: props.order.reference,
                }).url,
                {
                    preserveScroll: true,
                },
            );
        }
    },
);
</script>

<template>
    <Card class="p-6">
        <h2 class="mb-6 flex items-center text-lg font-bold">
            <Gift class="mr-2 h-5 w-5" />
            Progres Pengiriman
        </h2>

        <div class="space-y-6">
            <!-- Admin IGN -->
            <div>
                <Label class="mb-2 block">IGN Akun Admin</Label>
                <div class="flex gap-2">
                    <Input
                        v-model="adminIGNForm.admin_account_ign"
                        placeholder="Masukkan IGN admin"
                        class="flex-1"
                        @change="saveAdminIGN"
                    />
                    <Button
                        @click="saveAdminIGN"
                        size="sm"
                        :disabled="!adminIGNForm.admin_account_ign"
                    >
                        Simpan
                    </Button>
                </div>
            </div>

            <Separator />

            <!-- Friendship Verification -->
            <div>
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="font-semibold">Verifikasi Pertemanan</h3>
                    <CheckCircle2
                        v-if="
                            adminAddFriendForm.admin_add_friend &&
                            userAddFriendForm.user_confirm_friend
                        "
                        class="h-5 w-5 text-green-500"
                    />
                </div>

                <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                    <!-- Admin Sent Friend Request -->
                    <div
                        class="rounded-lg border p-4"
                        :class="
                            adminAddFriendForm.admin_add_friend
                                ? 'border-green-500/50 bg-green-500/10'
                                : 'border-border'
                        "
                    >
                        <div class="mb-3 flex items-center gap-2">
                            <UserPlus class="h-4 w-4 text-muted-foreground" />
                            <span class="text-sm font-semibold"
                                >Admin Mengirim Permintaan</span
                            >
                        </div>

                        <div class="mb-3">
                            <Label
                                class="mb-1 block text-xs text-muted-foreground"
                                >Permintaan Dikirim Pada</Label
                            >
                            <Input
                                type="datetime-local"
                                v-model="
                                    adminAddFriendForm.admin_add_friend_timestamp
                                "
                                class="w-full"
                            />
                        </div>

                        <div class="mb-3">
                            <Label
                                class="mb-1 block text-xs text-muted-foreground"
                                >Unggah Bukti</Label
                            >
                            <input
                                type="file"
                                accept="image/*"
                                @change="handleAdminProofUpload"
                                class="hidden"
                                id="admin-proof-upload"
                            />
                            <label
                                for="admin-proof-upload"
                                class="flex cursor-pointer items-center justify-center rounded-lg border-2 border-dashed p-3 hover:border-primary"
                            >
                                <Upload
                                    class="mr-2 h-4 w-4 text-muted-foreground"
                                />
                                <span class="text-xs">
                                    {{
                                        adminProofPreview
                                            ? 'Ganti Tangkapan Layar'
                                            : 'Unggah Tangkapan Layar'
                                    }}
                                </span>
                            </label>
                            <img
                                v-if="adminProofPreview"
                                :src="adminProofPreview"
                                alt="Pratinjau bukti permintaan pertemanan admin"
                                class="mt-2 w-full rounded-lg"
                            />
                            <img
                                v-else-if="
                                    order.submited?.admin_add_friend_proof
                                "
                                :src="order.submited?.admin_add_friend_proof"
                                alt="Bukti permintaan pertemanan admin"
                                class="mt-2 w-full rounded-lg"
                            />
                        </div>

                        <Button
                            @click="toggleAdminAddFriend"
                            :variant="
                                adminAddFriendForm.admin_add_friend
                                    ? 'default'
                                    : 'outline'
                            "
                            size="sm"
                            class="w-full"
                        >
                            {{
                                adminAddFriendForm.admin_add_friend
                                    ? 'Permintaan Terkirim'
                                    : 'Tandai Sudah Dikirim'
                            }}
                        </Button>
                    </div>

                    <!-- User Accepted Friend Request -->
                    <div
                        class="rounded-lg border p-4"
                        :class="
                            userAddFriendForm.user_confirm_friend
                                ? 'border-green-500/50 bg-green-500/10'
                                : 'border-border'
                        "
                    >
                        <div class="mb-3 flex items-center gap-2">
                            <CheckCircle2
                                class="h-4 w-4 text-muted-foreground"
                            />
                            <span class="text-sm font-semibold"
                                >Pengguna Menerima Permintaan</span
                            >
                        </div>

                        <div class="mb-3">
                            <Label
                                class="mb-1 block text-xs text-muted-foreground"
                                >Diterima Pada</Label
                            >
                            <Input
                                type="datetime-local"
                                v-model="
                                    userAddFriendForm.user_confirm_friend_timestamp
                                "
                                class="w-full"
                            />
                        </div>

                        <div class="mb-3">
                            <Label
                                class="mb-1 block text-xs text-muted-foreground"
                                >Unggah Bukti</Label
                            >
                            <input
                                type="file"
                                accept="image/*"
                                @change="handleUserProofUpload"
                                class="hidden"
                                id="user-proof-upload"
                            />
                            <label
                                for="user-proof-upload"
                                class="flex cursor-pointer items-center justify-center rounded-lg border-2 border-dashed p-3 hover:border-primary"
                            >
                                <Upload
                                    class="mr-2 h-4 w-4 text-muted-foreground"
                                />
                                <span class="text-xs">
                                    {{
                                        userProofPreview
                                            ? 'Ganti Tangkapan Layar'
                                            : 'Unggah Tangkapan Layar'
                                    }}
                                </span>
                            </label>
                            <img
                                v-if="userProofPreview"
                                :src="userProofPreview"
                                alt="Pratinjau bukti konfirmasi pertemanan pengguna"
                                class="mt-2 w-full rounded-lg"
                            />
                            <img
                                v-else-if="
                                    order.submited?.user_confirm_friend_proof
                                "
                                :src="order.submited?.user_confirm_friend_proof"
                                alt="Bukti konfirmasi pertemanan pengguna"
                                class="mt-2 w-full rounded-lg"
                            />
                        </div>

                        <Button
                            @click="toggleUserAddFriend"
                            :variant="
                                userAddFriendForm.user_confirm_friend
                                    ? 'default'
                                    : 'outline'
                            "
                            size="sm"
                            class="w-full"
                        >
                            {{
                                userAddFriendForm.user_confirm_friend
                                    ? 'Diterima'
                                    : 'Tandai Sudah Diterima'
                            }}
                        </Button>
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2 xl:grid-cols-2">
                    <Button
                        @click="sendFriendRequestNotification"
                        variant="outline"
                        size="sm"
                        class="h-auto min-h-8 py-1.5 text-center whitespace-normal"
                    >
                        <Send class="mr-2 h-4 w-4 shrink-0" />
                        Kirim Notifikasi: Permintaan Pertemanan
                    </Button>
                    <Button
                        @click="sendWaitNotification"
                        variant="outline"
                        size="sm"
                        class="h-auto min-h-8 py-1.5 text-center whitespace-normal"
                    >
                        <Clock class="mr-2 h-4 w-4 shrink-0" />
                        Kirim Notifikasi: Tunggu 7 Hari
                    </Button>
                </div>
            </div>

            <Separator />

            <!-- Countdown Timer -->
            <div
                v-if="countdownEndDate"
                class="rounded-lg border p-4"
                :class="
                    countdownRemaining === 'SIAP DIKIRIM'
                        ? 'border-red-500/50 bg-red-500/10'
                        : 'border-orange-500/50 bg-orange-500/10'
                "
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <Clock class="h-5 w-5 shrink-0" />
                        <span class="font-semibold"
                            >Hitung Mundur Masa Tunggu</span
                        >
                    </div>
                    <span
                        class="font-mono text-base font-bold sm:text-lg"
                        :class="
                            countdownRemaining === 'SIAP DIKIRIM'
                                ? 'animate-pulse text-lg text-red-500 sm:text-xl'
                                : 'text-orange-500'
                        "
                    >
                        {{ countdownRemaining }}
                    </span>
                </div>
                <div class="mt-2 text-xs text-muted-foreground">
                    <div class="flex flex-wrap justify-between gap-1">
                        <span
                            >Mulai:
                            {{
                                userConfirmFriendAt?.format('DD MMMM, HH:mm')
                            }}</span
                        >
                        <span
                            >Berakhir:
                            {{
                                countdownEndDate.format('DD MMMM, HH:mm')
                            }}</span
                        >
                    </div>
                </div>
                <div
                    v-if="countdownRemaining === 'SIAP DIKIRIM'"
                    class="mt-3 text-center"
                >
                    <p class="text-lg font-bold text-red-500">
                        GIFT SIAP DIKIRIM!
                    </p>
                </div>
            </div>

            <Separator />

            <!-- Final Gift Delivery Proof -->
            <div class="rounded-lg border p-4">
                <Label class="mb-2 block text-sm font-semibold"
                    >Bukti Pengiriman Gift Akhir</Label
                >
                <input
                    type="file"
                    accept="image/*,video/*"
                    @change="handleGiftProofUpload"
                    class="hidden"
                    id="gift-proof-upload"
                />
                <label
                    for="gift-proof-upload"
                    class="flex cursor-pointer items-center justify-center rounded-lg border-2 border-dashed p-4 hover:border-primary"
                >
                    <Upload class="mr-2 h-4 w-4 text-muted-foreground" />
                    <span class="text-sm">
                        {{
                            giftProofPreview
                                ? 'Ganti Berkas'
                                : 'Unggah Gambar/Video'
                        }}
                    </span>
                </label>
                <img
                    v-if="giftProofPreview"
                    :src="giftProofPreview"
                    alt="Pratinjau bukti pengiriman gift"
                    class="mt-2 w-full rounded-lg"
                />
                <img
                    v-else-if="order.submited?.gift_send_proof"
                    :src="order.submited?.gift_send_proof"
                    alt="Bukti pengiriman gift"
                    class="mt-2 w-full rounded-lg"
                />
            </div>

            <Separator />

            <!-- Send Gift -->
            <div
                class="rounded-lg border p-4"
                :class="
                    giftSendForm.gift_send
                        ? 'border-green-500/50 bg-green-500/10'
                        : 'border-border'
                "
            >
                <div class="mb-3 flex items-center gap-2">
                    <Gift class="h-5 w-5 text-muted-foreground" />
                    <span class="font-semibold">Kirim Gift</span>
                </div>
                <Button
                    @click="toggleGiftSend"
                    :variant="giftSendForm.gift_send ? 'default' : 'outline'"
                    class="w-full"
                >
                    {{
                        giftSendForm.gift_send
                            ? 'Gift Terkirim'
                            : 'Konfirmasi Gift Terkirim'
                    }}
                </Button>

                <!-- Notify Gift Completion Button -->
                <Button
                    v-if="giftSendForm.gift_send"
                    @click="sendGiftCompletionNotification"
                    variant="outline"
                    size="sm"
                    class="mt-2 w-full"
                >
                    <Send class="mr-2 h-4 w-4" />
                    Kirim Notifikasi: Gift Selesai
                </Button>
            </div>

            <!-- Status Indicators -->
            <div class="space-y-3">
                <div
                    v-if="order.submited?.dispute"
                    class="rounded-lg border border-yellow-500/50 bg-yellow-500/10 p-4"
                >
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="h-5 w-5 text-yellow-500" />
                        <span class="font-semibold text-yellow-500"
                            >Sengketa Aktif</span
                        >
                    </div>
                </div>

                <div
                    v-if="order.submited?.done"
                    class="rounded-lg border border-green-500/50 bg-green-500/10 p-4"
                >
                    <div class="flex items-center gap-2">
                        <CheckCircle2 class="h-5 w-5 text-green-500" />
                        <span class="font-semibold text-green-500"
                            >Pesanan Selesai</span
                        >
                    </div>
                </div>
            </div>
        </div>
    </Card>
</template>
