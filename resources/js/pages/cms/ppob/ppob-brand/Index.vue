<script setup lang="ts">
import {
    create,
    destroy,
    edit,
} from '@/actions/App/Http/Controllers/Cms/PPOB/PPOBBrandController';
import Heading from '@/components/Heading.vue';
import ResourceTable from '@/components/ResourceTable.vue';
import { Button } from '@/components/ui/button';
import Label from '@/components/ui/label/Label.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useFilter } from '@/composables/useFilter';
import { usePermission } from '@/composables/usePermission';
import { useSwal } from '@/composables/useSwal';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginationItem, type BreadcrumbItem } from '@/types';
import { PPOBBrandDataItem, PPOBCategoryDataItem } from '@/types/cms/ppob';
import { Head, router } from '@inertiajs/vue3';
import { ModalLink } from '@inertiaui/modal-vue';
import dayjs from 'dayjs';
import { Image, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

defineProps<{
    categories: PPOBCategoryDataItem[];
    data: PaginationItem<PPOBBrandDataItem>;
    orderBy?: string;
    order?: 'asc' | 'desc';
    search?: string;
    paginate?: number;
    resource: string;
}>();

const { confirm, toast } = useSwal();
const { hasPermission } = usePermission();
const { updateParams } = useFilter();

const title = 'Brand PPOB';
const description =
    'Kelola brand layanan PPOB, termasuk tambah, ubah, dan hapus data.';

const columns = [
    { label: 'Kategori', key: 'category', sortable: false },
    { label: 'Provider', key: 'provider', sortable: true },
    { label: 'Nama', key: 'name', sortable: true },
    { label: 'Gambar', key: 'image', sortable: false },
    { label: 'Urutan', key: 'order', sortable: true },
    { label: 'Unggulan', key: 'featured', sortable: true },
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
        title: 'PPOB',
        href: '#',
    },
    {
        title: title,
        href: '#',
    },
];

// Filter State
const filter_category_id = ref<number | null>(null);
const filter_provider = ref<string | null>(null);

watch(filter_category_id, (newValue) => {
    updateParams({
        filter_category_id: newValue || undefined,
    });
});

watch(filter_provider, (newValue) => {
    updateParams({
        filter_provider: newValue || undefined,
    });
});

defineOptions({ layout: AppLayout });
usePageBreadcrumbs(breadcrumbItems);
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
        <Head :title="title" />
            <div class="flex flex-wrap items-center justify-between">
                <Heading :title="title" :description="description" />
                <div class="flex items-center gap-2">
                    <ModalLink
                        :href="create().url"
                        max-width="5xl"
                        slideover
                        v-if="hasPermission('create' + resource)"
                    >
                        <Button>
                            <Plus class="h-4 w-4" />
                            Tambah
                        </Button>
                    </ModalLink>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="flex flex-col">
                    <Label for="filter_category_id" class="mb-3"
                        >Filter Kategori</Label
                    >
                    <Select
                        name="filter_category_id"
                        v-model="filter_category_id"
                    >
                        <SelectTrigger
                            id="filter_category_id"
                            class="mt-1 w-full"
                        >
                            <SelectValue placeholder="Pilih Kategori" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="null">
                                -- Semua Kategori --
                            </SelectItem>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="flex flex-col">
                    <Label for="filter_provider" class="mb-3"
                        >Filter Provider</Label
                    >
                    <Select name="filter_provider" v-model="filter_provider">
                        <SelectTrigger id="filter_provider" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih Provider" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="null">
                                -- Semua Provider --
                            </SelectItem>
                            <SelectItem value="digiflazz">
                                Digiflazz
                            </SelectItem>
                            <SelectItem value="gift"> Gift </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
            <ResourceTable
                :data="data"
                :columns="columns"
                :order-by="orderBy"
                :order="order"
                :search="search"
                :paginate="paginate"
            >
                <template #category="{ row }">
                    {{ row.category?.name }}
                </template>
                <template #image="{ row }">
                    <img
                        v-if="row.image"
                        :src="row.image"
                        alt="Gambar Brand"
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
                <template #featured="{ row }">
                    <span
                        :class="{
                            'rounded-full px-2 py-1 text-xs font-semibold': true,
                            'bg-green-100 text-green-800': row.featured,
                            'bg-red-100 text-red-800': !row.featured,
                        }"
                    >
                        {{ row.featured ? 'Ya' : 'Tidak' }}
                    </span>
                </template>
                <template #created_at="{ row }">
                    {{ dayjs(row.created_at).format('DD MMMM YYYY HH:mm:ss') }}
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <ModalLink
                            :href="edit({ brand: row.slug }).url"
                            max-width="5xl"
                            slideover
                            v-if="hasPermission('update' + resource)"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Edit brand PPOB"
                            >
                                <Pencil aria-hidden="true" class="h-4 w-4" />
                            </Button>
                        </ModalLink>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Hapus brand PPOB"
                            v-if="hasPermission('delete' + resource)"
                            @click="
                                confirm({
                                    title: 'Hapus Brand PPOB',
                                    text: 'Tindakan ini tidak dapat dibatalkan.',
                                    icon: 'warning',
                                    confirmButtonText: 'Ya, hapus!',
                                    cancelButtonText: 'Batal',
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        router.delete(
                                            destroy({ brand: row.slug }).url,
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                                onSuccess: () => {
                                                    toast.fire({
                                                        icon: 'success',
                                                        title: 'Brand PPOB berhasil dihapus.',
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
