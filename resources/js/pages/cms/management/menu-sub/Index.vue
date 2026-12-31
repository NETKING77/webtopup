<script setup lang="ts">
import { index as menusIndex } from '@/actions/App/Http/Controllers/Cms/Management/MenuController';
import {
    create,
    destroy,
    edit,
} from '@/actions/App/Http/Controllers/Cms/Management/MenuSubController';
import Heading from '@/components/Heading.vue';
import ResourceTable from '@/components/ResourceTable.vue';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/composables/usePermission';
import { useSwal } from '@/composables/useSwal';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { BreadcrumbItem, PaginationItem } from '@/types';
import { MenuDataItem, MenuSubDataItem } from '@/types/cms/management';
import { Head, router } from '@inertiajs/vue3';
import { ModalLink } from '@inertiaui/modal-vue';
import dayjs from 'dayjs';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps<{
    data: PaginationItem<MenuSubDataItem>;
    order: 'asc' | 'desc';
    orderBy: string;
    paginate: number;
    searchBySpecific: string;
    search: string;
    resource: string;
    menu: MenuDataItem;
}>();

const { confirm, toast } = useSwal();
const { hasPermission } = usePermission();

const title = 'Sub Menu ' + props.menu.name;
const description =
    'Kelola sub menu untuk ' + props.menu.name + ' pada aplikasi.';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Manajemen',
        href: '#',
    },
    {
        title: 'Manajemen Menu',
        href: menusIndex().url,
    },
    {
        title: title,
        href: '#',
    },
];

const columns = [
    { label: 'Nama', key: 'menu_subs.name', sortable: true },
    { label: 'URL', key: 'menu_subs.url', sortable: true },
    { label: 'Icon', key: 'menu_subs.icon', sortable: true },
    { label: 'Urutan', key: 'menu_subs.order', sortable: true },
    {
        label: 'Pola Aktif',
        key: 'menu_subs.active_pattern',
        sortable: true,
    },
    { label: 'Status', key: 'menu_subs.status', sortable: true },
    { label: 'Dibuat Pada', key: 'menu_subs.created_at', sortable: true },
    {
        label: 'Aksi',
        key: 'actions',
        sortable: false,
        class: 'w-24 text-center',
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
                    :href="create({ menu: menu.id }).url"
                    slideover
                    v-if="hasPermission('create' + resource)"
                >
                    <Button>
                        <Plus />
                        Tambah
                    </Button>
                </ModalLink>
            </div>

            <ResourceTable
                :data="data"
                :columns="columns"
                :order="order"
                :orderBy="orderBy"
                :paginate="paginate"
                :searchBySpecific="searchBySpecific"
                :search="search"
                :hasActions="true"
            >
                <template #menu_subs.name="{ row }">
                    {{ row.name }}
                </template>
                <template #menu_subs.url="{ row }">
                    {{ row.url }}
                </template>
                <template #menu_subs.icon="{ row }">
                    {{ row.icon ?? '-' }}
                </template>
                <template #menu_subs.order="{ row }">
                    {{ row.order }}
                </template>
                <template #menu_subs.active_pattern="{ row }">
                    {{ row.active_pattern }}
                </template>
                <template #menu_subs.status="{ row }">
                    <span
                        :class="{
                            'rounded-full px-2 py-1 text-sm font-medium': true,
                            'bg-green-100 text-green-800': row.status,
                            'bg-red-100 text-red-800': !row.status,
                        }"
                    >
                        {{ row.status ? 'Aktif' : 'Tidak Aktif' }}
                    </span>
                </template>
                <template #menu_subs.created_at="{ row }">
                    {{
                        dayjs(row.created_at)
                            .locale('id')
                            .format('DD MMMM YYYY HH:mm:ss')
                    }}
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <ModalLink
                            :href="
                                edit({ menu: menu.id, sub_menu: row.id }).url
                            "
                            slideover
                            v-if="hasPermission('update' + resource)"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Edit sub menu"
                            >
                                <Pencil aria-hidden="true" class="h-4 w-4" />
                            </Button>
                        </ModalLink>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Hapus sub menu"
                            v-if="hasPermission('delete' + resource)"
                            @click="
                                confirm({
                                    title: 'Hapus Sub Menu?',
                                    text: 'Tindakan ini tidak dapat dibatalkan.',
                                    icon: 'warning',
                                    confirmButtonText: 'Ya, hapus!',
                                    cancelButtonText: 'Batal',
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        router.delete(
                                            destroy({
                                                menu: menu.id,
                                                sub_menu: row.id,
                                            }).url,
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                                onSuccess: () => {
                                                    toast.fire({
                                                        icon: 'success',
                                                        title: 'Sub menu berhasil dihapus.',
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
