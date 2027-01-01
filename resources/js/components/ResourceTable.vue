<script setup lang="ts" generic="T">
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useFilter } from '@/composables/useFilter';
import { useLocale } from '@/composables/useLocale';
import { PaginationItem } from '@/types';
import { useDebounceFn } from '@vueuse/core';
import {
    ChevronDown,
    ChevronUp,
    ChevronsUpDown,
    Search,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Column {
    label: string;
    key: string;
    sortable?: boolean;
    class?: string;
}

const props = withDefaults(
    defineProps<{
        data: PaginationItem<T>;
        columns: Column[];
        orderBy?: string;
        order?: 'asc' | 'desc';
        search?: string;
        paginate?: number;
        selectable?: boolean;
        selected?: (string | number)[];
        keyField?: string;
        localized?: boolean;
    }>(),
    {
        orderBy: 'id',
        order: 'desc',
        search: '',
        paginate: 10,
        selectable: false,
        selected: () => [],
        keyField: 'reference',
        localized: false,
    },
);

const { updateParams } = useFilter();
const { t } = useLocale();

const emit = defineEmits<{
    'update:search': [value: string];
    'update:order': [value: 'asc' | 'desc'];
    'update:orderBy': [value: string];
    'update:paginate': [value: number];
    'update:selected': [value: (string | number)[]];
}>();

const localSearch = ref(props.search);

const handleSearch = useDebounceFn((value: string) => {
    emit('update:search', value);
    updateParams({ search: value, page: 1 }); // Reset to page 1 on search
}, 300);

watch(
    () => props.search,
    (val) => {
        localSearch.value = val;
    },
);

const formatPaginationLabel = (label: string): string =>
    label
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/&hellip;/g, '…')
        .replace(/<[^>]*>/g, '')
        .trim();

const handleSort = (key: string) => {
    let newOrder: 'asc' | 'desc' = 'asc';
    if (props.orderBy === key) {
        newOrder = props.order === 'asc' ? 'desc' : 'asc';
    }
    emit('update:orderBy', key);
    emit('update:order', newOrder);
    updateParams({ orderBy: key, order: newOrder });
};

const handlePaginate = (value: number) => {
    emit('update:paginate', value);
    updateParams({ paginate: value, page: 1 });
};

// Helper for pagination links
const onPageClick = (url: string | null) => {
    if (url) {
        const urlObj = new URL(url, window.location.origin);
        const newParams = Object.fromEntries(urlObj.searchParams.entries());

        if (!newParams.page) {
            newParams.page = '1';
        }

        updateParams(newParams);
    }
};

const isAllSelected = computed(() => {
    if (!props.data.data.length) return false;
    return props.data.data.every((row: any) =>
        props.selected.includes(row[props.keyField]),
    );
});

const isSomeSelected = computed(() => {
    if (!props.data.data.length || isAllSelected.value) return false;
    return props.data.data.some((row: any) =>
        props.selected.includes(row[props.keyField]),
    );
});

const toggleAll = (checked: boolean | 'indeterminate') => {
    const isChecked = checked === 'indeterminate' ? true : checked;
    const pageKeys = props.data.data.map((row: any) => row[props.keyField]);
    let newSelected = [...props.selected];

    if (isChecked) {
        // Add all keys from current page
        pageKeys.forEach((k) => {
            if (!newSelected.includes(k)) {
                newSelected.push(k);
            }
        });
    } else {
        // Remove all keys from current page
        newSelected = newSelected.filter((k) => !pageKeys.includes(k));
    }

    emit('update:selected', newSelected);
};

const toggleRow = (
    checked: boolean | 'indeterminate',
    key: string | number,
) => {
    const isChecked = checked === 'indeterminate' ? true : checked;
    let newSelected = [...props.selected];
    if (isChecked) {
        if (!newSelected.includes(key)) {
            newSelected.push(key);
        }
    } else {
        newSelected = newSelected.filter((k) => k !== key);
    }
    emit('update:selected', newSelected);
};
</script>

<template>
    <div class="space-y-4">
        <!-- Toolbar -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
        >
            <div class="relative w-full sm:max-w-sm sm:flex-1">
                <Search
                    aria-hidden="true"
                    class="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground"
                />
                <Input
                    v-model="localSearch"
                    :aria-label="
                        localized ? t('table.searchAria') : 'Cari data'
                    "
                    :placeholder="
                        localized ? t('table.searchPlaceholder') : 'Cari...'
                    "
                    class="pl-9"
                    @input="
                        handleSearch(($event.target as HTMLInputElement).value)
                    "
                />
            </div>
            <div class="flex items-center justify-between gap-2 sm:justify-end">
                <span
                    class="text-xs whitespace-nowrap text-muted-foreground sm:text-sm"
                    >{{
                        localized ? t('table.rowsPerPage') : 'Baris per halaman'
                    }}</span
                >
                <Select
                    :model-value="String(paginate)"
                    @update:model-value="(v) => handlePaginate(Number(v))"
                >
                    <SelectTrigger
                        :aria-label="
                            localized
                                ? t('table.rowsPerPage')
                                : 'Baris per halaman'
                        "
                        class="h-9 w-16 shrink-0"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="10">10</SelectItem>
                        <SelectItem value="25">25</SelectItem>
                        <SelectItem value="50">50</SelectItem>
                        <SelectItem value="100">100</SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto rounded-md border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead v-if="selectable" class="w-12">
                            <Checkbox
                                :model-value="
                                    isAllSelected
                                        ? true
                                        : isSomeSelected
                                          ? 'indeterminate'
                                          : false
                                "
                                @update:model-value="toggleAll"
                                aria-label="Pilih semua"
                            />
                        </TableHead>
                        <TableHead
                            v-for="col in columns"
                            :key="col.key"
                            :class="col.class"
                            :aria-sort="
                                col.sortable
                                    ? orderBy === col.key
                                        ? order === 'asc'
                                            ? 'ascending'
                                            : 'descending'
                                        : 'none'
                                    : undefined
                            "
                        >
                            <button
                                v-if="col.sortable"
                                type="button"
                                class="flex items-center gap-1 text-left font-medium hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                @click="handleSort(col.key)"
                            >
                                <span>{{ col.label }}</span>
                                <span aria-hidden="true" class="ml-1">
                                    <ChevronsUpDown
                                        v-if="orderBy !== col.key"
                                        class="h-3 w-3"
                                    />
                                    <ChevronUp
                                        v-else-if="order === 'asc'"
                                        class="h-3 w-3"
                                    />
                                    <ChevronDown v-else class="h-3 w-3" />
                                </span>
                            </button>
                            <span v-else>{{ col.label }}</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-if="data.data.length > 0">
                        <TableRow
                            v-for="row in data.data"
                            :key="(row as any).id"
                        >
                            <TableCell v-if="selectable">
                                <Checkbox
                                    :model-value="
                                        selected.includes(
                                            (row as any)[keyField],
                                        )
                                    "
                                    @update:model-value="
                                        (checked: boolean | 'indeterminate') =>
                                            toggleRow(
                                                checked,
                                                (row as any)[keyField],
                                            )
                                    "
                                    aria-label="Pilih baris"
                                />
                            </TableCell>
                            <TableCell
                                v-for="col in columns"
                                :key="col.key"
                                :class="col.class"
                            >
                                <slot :name="col.key" :row="row">
                                    {{ (row as any)[col.key] }}
                                </slot>
                            </TableCell>
                        </TableRow>
                    </template>
                    <TableRow v-else>
                        <TableCell
                            :colspan="
                                selectable ? columns.length + 1 : columns.length
                            "
                            class="h-24 text-center"
                        >
                            {{
                                localized
                                    ? t('table.noData')
                                    : 'Data tidak ditemukan.'
                            }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <!-- Pagination -->
        <div
            class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="text-xs text-muted-foreground sm:text-sm">
                {{
                    localized
                        ? t('table.showingSummary', {
                              from: data.from ?? 0,
                              to: data.to ?? 0,
                              total: data.total,
                          })
                        : `Menampilkan ${data.from ?? 0} sampai ${data.to ?? 0} dari ${data.total} data`
                }}
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!data.prev_page_url"
                    @click="onPageClick(data.prev_page_url)"
                >
                    {{ localized ? t('table.previous') : 'Sebelumnya' }}
                </Button>
                <div class="hidden flex-wrap gap-1 lg:flex">
                    <template
                        v-for="(link, i) in data.links.slice(1, -1)"
                        :key="i"
                    >
                        <Button
                            v-if="link.url || link.label === '...'"
                            :variant="link.active ? 'default' : 'outline'"
                            size="sm"
                            :disabled="!link.url"
                            @click="onPageClick(link.url)"
                        >
                            <span>{{ formatPaginationLabel(link.label) }}</span>
                        </Button>
                    </template>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!data.next_page_url"
                    @click="onPageClick(data.next_page_url)"
                >
                    {{ localized ? t('table.next') : 'Selanjutnya' }}
                </Button>
            </div>
        </div>
    </div>
</template>
