<script setup lang="ts">
import DepositTab from '@/components/profile/DepositTab.vue';
import PasswordTab from '@/components/profile/PasswordTab.vue';
import ProfileTab from '@/components/profile/ProfileTab.vue';
import TransactionTab from '@/components/profile/TransactionTab.vue';
import { useLocale } from '@/composables/useLocale';
import { useMainLayout } from '@/composables/useMainLayout';
import MainLayout from '@/layouts/MainLayout.vue';
import { PaginationItem } from '@/types';
import { OrderDataItem } from '@/types/cms/main';
import { Head } from '@inertiajs/vue3';
import { Lock, Receipt, User } from 'lucide-vue-next';
import { ref } from 'vue';

defineOptions({
    layout: MainLayout,
});

useMainLayout();

type Tab = 'profile' | 'password' | 'transactions' | 'deposit';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
    transactions: PaginationItem<OrderDataItem>;
    balance: number;
}>();

const activeTab = ref<Tab>('profile');
const { t } = useLocale();
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head :title="t('profile.pageTitle')" />

        <!-- Main Content -->
        <main class="flex-1">
            <div class="mx-auto max-w-7xl px-3 py-5 sm:px-4 sm:py-8 lg:px-6">
                <h1
                    class="mb-5 text-xl font-bold text-foreground sm:mb-6 sm:text-2xl"
                >
                    {{ t('profile.myProfile') }}
                </h1>

                <div class="grid gap-4 sm:gap-6 md:grid-cols-4">
                    <!-- Sidebar Tabs -->
                    <div class="min-w-0 md:col-span-1">
                        <div
                            class="rounded-lg border border-border/50 bg-card p-2 shadow-sm sm:p-3 md:p-4"
                        >
                            <nav
                                class="hide-scrollbar flex gap-1.5 overflow-x-auto md:flex-col md:gap-0 md:space-y-1"
                            >
                                <button
                                    type="button"
                                    :aria-current="
                                        activeTab === 'profile'
                                            ? 'page'
                                            : undefined
                                    "
                                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-2.5 text-left text-xs font-medium whitespace-nowrap transition-colors sm:text-sm md:w-full md:gap-3 md:px-4 md:py-3"
                                    :class="
                                        activeTab === 'profile'
                                            ? 'bg-primary text-white'
                                            : 'text-muted-foreground hover:bg-muted'
                                    "
                                    @click="activeTab = 'profile'"
                                >
                                    <User
                                        aria-hidden="true"
                                        class="h-4 w-4 shrink-0 md:h-5 md:w-5"
                                    />
                                    {{ t('profile.tabProfile') }}
                                </button>

                                <button
                                    type="button"
                                    :aria-current="
                                        activeTab === 'password'
                                            ? 'page'
                                            : undefined
                                    "
                                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-2.5 text-left text-xs font-medium whitespace-nowrap transition-colors sm:text-sm md:w-full md:gap-3 md:px-4 md:py-3"
                                    :class="
                                        activeTab === 'password'
                                            ? 'bg-primary text-white'
                                            : 'text-muted-foreground hover:bg-muted'
                                    "
                                    @click="activeTab = 'password'"
                                >
                                    <Lock
                                        aria-hidden="true"
                                        class="h-4 w-4 shrink-0 md:h-5 md:w-5"
                                    />
                                    {{ t('profile.tabPassword') }}
                                </button>

                                <button
                                    type="button"
                                    :aria-current="
                                        activeTab === 'transactions'
                                            ? 'page'
                                            : undefined
                                    "
                                    class="flex shrink-0 items-center gap-2 rounded-lg px-3 py-2.5 text-left text-xs font-medium whitespace-nowrap transition-colors sm:text-sm md:w-full md:gap-3 md:px-4 md:py-3"
                                    :class="
                                        activeTab === 'transactions'
                                            ? 'bg-primary text-white'
                                            : 'text-muted-foreground hover:bg-muted'
                                    "
                                    @click="activeTab = 'transactions'"
                                >
                                    <Receipt
                                        aria-hidden="true"
                                        class="h-4 w-4 shrink-0 md:h-5 md:w-5"
                                    />
                                    {{ t('profile.tabTransactions') }}
                                </button>

                                <!-- <button
                                    class="flex w-full items-center gap-3 rounded-lg px-4 py-3 text-left text-sm font-medium transition-colors"
                                    :class="
                                        activeTab === 'deposit'
                                            ? 'bg-primary text-white'
                                            : 'text-muted-foreground hover:bg-muted'
                                    "
                                    @click="activeTab = 'deposit'"
                                >
                                    <Wallet class="h-5 w-5" />
                                    Deposit
                                </button> -->
                            </nav>
                        </div>
                    </div>

                    <!-- Content Area -->
                    <div class="min-w-0 md:col-span-3">
                        <ProfileTab
                            v-if="activeTab === 'profile'"
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                        />

                        <PasswordTab v-if="activeTab === 'password'" />

                        <TransactionTab
                            v-if="activeTab === 'transactions'"
                            :transactions="transactions"
                        />

                        <DepositTab
                            v-if="activeTab === 'deposit'"
                            :balance="balance"
                        />
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
