<script setup lang="ts">
import {
    create,
    destroy,
    edit,
} from '@/actions/App/Http/Controllers/Cms/Management/RoleController';
import { index as rolePermission } from '@/actions/App/Http/Controllers/Cms/Management/RolePermissionController';
import Heading from '@/components/Heading.vue';
import ResourceTable from '@/components/ResourceTable.vue';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/composables/usePermission';
import { useSwal } from '@/composables/useSwal';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginationItem, type BreadcrumbItem } from '@/types';
import { RoleDataItem } from '@/types/cms/management';
import { Head, Link, router } from '@inertiajs/vue3';
import { ModalLink } from '@inertiaui/modal-vue';
import dayjs from 'dayjs';
import { Pencil, Plus, ShieldCheck, Trash2 } from 'lucide-vue-next';

defineProps<{
    data: PaginationItem<RoleDataItem>;
    orderBy?: string;
    order?: 'asc' | 'desc';
    search?: string;
    paginate?: number;
    resource: string;
}>();

const { confirm, toast } = useSwal();
const { hasPermission } = usePermission();

const title = 'Manajemen Role';
const description = 'Kelola role dan hak aksesnya pada aplikasi.';

const columns = [
    { label: 'Nama', key: 'name', sortable: true },
    { label: 'Guard', key: 'guard_name', sortable: true },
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
        title: 'Manajemen',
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
                <template #created_at="{ row }">
                    {{ dayjs(row.created_at).format('DD MMMM YYYY HH:mm:ss') }}
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center justify-center gap-2">
                        <ModalLink
                            :href="edit({ role: row.id }).url"
                            slideover
                            v-if="hasPermission('update' + resource)"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Edit role"
                            >
                                <Pencil aria-hidden="true" class="h-4 w-4" />
                            </Button>
                        </ModalLink>
                        <Link
                            :href="rolePermission({ role: row.id })"
                            v-if="hasPermission('validate' + resource)"
                        >
                            <Button
                                size="sm"
                                class="h-8 bg-yellow-500 px-2 text-black hover:bg-yellow-600"
                            >
                                <ShieldCheck class="h-4 w-4" />
                                Hak Akses
                            </Button>
                        </Link>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Hapus role"
                            v-if="hasPermission('delete' + resource)"
                            @click="
                                confirm({
                                    title: 'Hapus Role?',
                                    text: 'Tindakan ini tidak dapat dibatalkan.',
                                    icon: 'warning',
                                    confirmButtonText: 'Ya, hapus!',
                                    cancelButtonText: 'Batal',
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        router.delete(
                                            destroy({ role: row.id }).url,
                                            {
                                                preserveScroll: true,
                                                preserveState: true,
                                                onSuccess: () => {
                                                    toast.fire({
                                                        icon: 'success',
                                                        title: 'Role berhasil dihapus.',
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
