<script setup lang="ts">
import {
    create,
    destroy,
    edit,
} from '@/actions/App/Http/Controllers/Cms/Web/SliderController';
import Heading from '@/components/Heading.vue';
import ResourceTable from '@/components/ResourceTable.vue';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/composables/usePermission';
import { useSwal } from '@/composables/useSwal';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginationItem, type BreadcrumbItem } from '@/types';
import { SliderDataItem } from '@/types/cms/web';
import { Head, router } from '@inertiajs/vue3';
import { ModalLink } from '@inertiaui/modal-vue';
import dayjs from 'dayjs';
import { Image, Pencil, Plus, Trash2 } from 'lucide-vue-next';

defineProps<{
    data: PaginationItem<SliderDataItem>;
    orderBy?: string;
    order?: 'asc' | 'desc';
    search?: string;
    paginate?: number;
    resource: string;
}>();

const { confirm, toast } = useSwal();
const { hasPermission } = usePermission();

const title = 'Slider';
const description =
    'Kelola slider yang ditampilkan di beranda website. Anda dapat menambah, mengubah, dan menghapus slider sesuai kebutuhan.';

const columns = [
    { label: 'Judul', key: 'title', sortable: true },
    { label: 'Urutan', key: 'order', sortable: true },
    { label: 'Tautan', key: 'link', sortable: true },
    { label: 'Gambar', key: 'image', sortable: false },
    { label: 'Status', key: 'status', sortable: true },
    { label: 'Dibuat Pada', key: 'created_at', sortable: true },
    {
        label: 'Aksi',
        key: 'actions',
        sortable: false,
        class: 'w-24 text-center',
    },
];

// Breadcrumbs
const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Web',
        href: '#',
    },
    {
        title: title,
        href: '#',
    },
];

defineOptions({ layout: AppLayout });
usePageBreadcrumbs(breadcrumbItems);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <Head :title="title" />
            <div class="flex items-center justify-between">
                <Heading :title="title" :description="description" />
                <ModalLink
                    :href="create().url"
                    slideover
                    v-if="hasPermission('create' + resource)"
                >
                    <Button>
                        <Plus class="h-4 w-4" />
                        Tambah
                    </Button>
                </ModalLink>
            </div>
            <ResourceTable
                :data="data"
                :columns="columns"
                :order-by="orderBy"
                :order="order"
                :search="search"
                :paginate="paginate"
            >
                <template #image="{ row }">
                    <img
                        v-if="row.image"
                        :src="row.image"
                        alt="Gambar Slider"
                        class="h-15 w-15 rounded object-cover"
                    />
                    <div
                        v-else
                        class="flex h-15 w-15 items-center justify-center rounded bg-muted"
                    >
                        <Image class="h-6 w-6" />
                    </div>
                </template>
                <template #status="{ row }">
                    <span
                        :class="{
                            'rounded-full px-2 py-1 text-xs font-semibold': true,
                            'bg-green-100 text-green-800': row.status,
                            'bg-red-100 text-red-800': !row.status,
                        }"
                    >
                        {{ row.status ? 'Aktif' : 'Tidak Aktif' }}
                    </span>
                </template>
                <template #created_at="{ row }">
                    {{ dayjs(row.created_at).format('DD MMMM YYYY HH:mm:ss') }}
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <ModalLink
                            :href="edit({ slider: row.id }).url"
                            slideover
                            v-if="hasPermission('update' + resource)"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Edit slider"
                            >
                                <Pencil aria-hidden="true" class="h-4 w-4" />
                            </Button>
                        </ModalLink>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Hapus slider"
                            v-if="hasPermission('delete' + resource)"
                            @click="
                                confirm({
                                    title: 'Hapus Slider?',
                                    text: 'Tindakan ini tidak dapat dibatalkan.',
                                    icon: 'warning',
                                    confirmButtonText: 'Ya, hapus!',
                                    cancelButtonText: 'Batal',
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        router.delete(
                                            destroy({ slider: row.id }).url,
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                                onSuccess: () => {
                                                    toast.fire({
                                                        icon: 'success',
                                                        title: 'Slider berhasil dihapus.',
                                                    });
                                                },
                                            },
                                        );
                                    }
                                })
                            "
                        >
                            <Trash2
                                aria-hidden="true"
                                class="h-4 w-4 text-destructive"
                            />
                        </Button>
                    </div>
                </template>
            </ResourceTable>
    </div>
</template>
