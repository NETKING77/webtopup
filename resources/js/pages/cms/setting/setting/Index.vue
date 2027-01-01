<script setup lang="ts">
import {
    index,
    refreshExchangeRate,
    save,
} from '@/actions/App/Http/Controllers/Cms/Setting/SettingController';
import Heading from '@/components/Heading.vue';
import ContentPagesTab from '@/components/settings/ContentPagesTab.vue';
import GeneralInformationTab from '@/components/settings/GeneralInformationTab.vue';
import MaintenanceTab from '@/components/settings/MaintenanceTab.vue';
import ManualTransferTab from '@/components/settings/ManualTransferTab.vue';
import WhatsAppTemplatesTab from '@/components/settings/WhatsAppTemplatesTab.vue';
import { Button } from '@/components/ui/button';
import { useSwal } from '@/composables/useSwal';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Setting } from '@/types/cms/setting';
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

type Tab = 'general' | 'content' | 'templates' | 'transfer' | 'maintenance';

interface ExchangeRateInfo {
    usd_to_idr: number;
    source: 'auto' | 'manual' | 'fallback';
    mode: 'auto' | 'manual';
    manual_rate: number;
    updated_at: string | null;
}

defineProps<{
    settingRecord: Setting | null;
    exchangeRateInfo?: ExchangeRateInfo;
}>();

const isRefreshingRate = ref(false);

const handleRefreshRate = () => {
    isRefreshingRate.value = true;
    router.post(
        refreshExchangeRate.url(),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.fire({
                    icon: 'success',
                    title: 'Kurs USD berhasil diperbarui.',
                });
            },
            onError: () => {
                toast.fire({
                    icon: 'error',
                    title: 'Gagal memperbarui kurs USD.',
                });
            },
            onFinish: () => {
                isRefreshingRate.value = false;
            },
        },
    );
};

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Pengaturan',
        href: index().url,
    },
];

const { toast } = useSwal();

const title = 'Pengaturan Website';
const description = 'Kelola konfigurasi dan pengaturan website Anda';

// Active tab
const activeTab = ref<Tab>('general');

defineOptions({ layout: AppLayout });
usePageBreadcrumbs(breadcrumbItems);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-5 rounded-xl sm:gap-6">
        <Head :title="title" />
        <Heading :title="title" :description="description" />

        <Form
            v-bind="save.form()"
            :onSuccess="
                () =>
                    toast.fire({
                        icon: 'success',
                        title: 'Pengaturan berhasil disimpan.',
                    })
            "
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <!-- Tabs Header with Save Button -->
            <div
                class="flex items-center justify-between gap-2 overflow-hidden rounded-lg border bg-card"
            >
                <div
                    class="hide-scrollbar flex min-w-0 flex-1 gap-4 overflow-x-auto px-4 sm:gap-6 sm:px-6"
                >
                    <Button
                        type="button"
                        variant="ghost"
                        class="relative rounded-none px-0 py-4 text-sm font-medium whitespace-nowrap hover:bg-transparent"
                        :class="
                            activeTab === 'general'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'general'"
                    >
                        Informasi Umum
                        <span
                            v-if="activeTab === 'general'"
                            class="absolute right-0 bottom-0 left-0 h-0.5 bg-primary"
                        ></span>
                    </Button>

                    <Button
                        type="button"
                        variant="ghost"
                        class="relative rounded-none px-0 py-4 text-sm font-medium whitespace-nowrap hover:bg-transparent"
                        :class="
                            activeTab === 'content'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'content'"
                    >
                        Halaman Konten
                        <span
                            v-if="activeTab === 'content'"
                            class="absolute right-0 bottom-0 left-0 h-0.5 bg-primary"
                        ></span>
                    </Button>

                    <Button
                        type="button"
                        variant="ghost"
                        class="relative rounded-none px-0 py-4 text-sm font-medium whitespace-nowrap hover:bg-transparent"
                        :class="
                            activeTab === 'templates'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'templates'"
                    >
                        Template WhatsApp
                        <span
                            v-if="activeTab === 'templates'"
                            class="absolute right-0 bottom-0 left-0 h-0.5 bg-primary"
                        ></span>
                    </Button>

                    <Button
                        type="button"
                        variant="ghost"
                        class="relative rounded-none px-0 py-4 text-sm font-medium whitespace-nowrap hover:bg-transparent"
                        :class="
                            activeTab === 'transfer'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'transfer'"
                    >
                        Transfer Manual
                        <span
                            v-if="activeTab === 'transfer'"
                            class="absolute right-0 bottom-0 left-0 h-0.5 bg-primary"
                        ></span>
                    </Button>

                    <Button
                        type="button"
                        variant="ghost"
                        class="relative rounded-none px-0 py-4 text-sm font-medium whitespace-nowrap hover:bg-transparent"
                        :class="
                            activeTab === 'maintenance'
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'maintenance'"
                    >
                        Pemeliharaan
                        <span
                            v-if="activeTab === 'maintenance'"
                            class="absolute right-0 bottom-0 left-0 h-0.5 bg-primary"
                        ></span>
                    </Button>
                </div>

                <div class="hidden shrink-0 px-4 py-2 lg:block lg:px-6">
                    <Button :disabled="processing" size="default">
                        Simpan Pengaturan
                    </Button>
                </div>
            </div>

            <!-- Tab Content -->
            <div class="rounded-lg border bg-card p-4 sm:p-6">
                <GeneralInformationTab
                    v-if="activeTab === 'general'"
                    :setting="settingRecord?.value"
                    :exchange-rate-info="exchangeRateInfo"
                    :is-refreshing-rate="isRefreshingRate"
                    :errors="errors"
                    @refresh-rate="handleRefreshRate"
                />

                <ContentPagesTab
                    v-if="activeTab === 'content'"
                    :setting="settingRecord?.value"
                    :errors="errors"
                />

                <WhatsAppTemplatesTab
                    v-if="activeTab === 'templates'"
                    :setting="settingRecord?.value"
                    :errors="errors"
                />

                <ManualTransferTab
                    v-if="activeTab === 'transfer'"
                    :setting="settingRecord?.value"
                    :errors="errors"
                />

                <MaintenanceTab
                    v-if="activeTab === 'maintenance'"
                    :setting="settingRecord?.value"
                    :errors="errors"
                />
            </div>

            <!-- Bottom Save Button -->
            <div class="flex justify-end rounded-lg border bg-card p-4">
                <Button :disabled="processing" size="default">
                    Simpan Pengaturan
                </Button>
            </div>
        </Form>
    </div>
</template>
