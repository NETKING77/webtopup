<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Cms/PPOB/PPOBProductController';
import ImageUploadPreview from '@/components/ImageUploadPreview.vue';
import InputDescription from '@/components/InputDescription.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import MoneyInput from '@/components/ui/money-input/MoneyInput.vue';
import QuilTextEditor from '@/components/ui/quil-editor/QuilTextEditor.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import usePPOBQuery from '@/composables/query/usePPOBQuery';
import { useSwal } from '@/composables/useSwal';
import { PPOBCategoryDataItem } from '@/types/cms/ppob';
import { Form } from '@inertiajs/vue3';
import { Modal } from '@inertiaui/modal-vue';
import { Save } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

defineProps<{
    categories: PPOBCategoryDataItem[];
}>();

const { toast } = useSwal();

const { fetchBrands } = usePPOBQuery();

// Selected category state
const selectedCategory = ref<number>();
const selectedBrand = ref<number | null>();

// Fetch brands
const { data: brandsData, isFetching: isBrandsFetching } = fetchBrands(
    computed(() =>
        selectedCategory.value ? Number(selectedCategory.value) : 0,
    ),
    5 * 60 * 1000,
);

// Description state
const description = ref<string>('');

// Reset selectedBrand when selectedCategory changes
watch(selectedCategory, () => {
    selectedBrand.value = null;
});

// Provider state
const provider = ref<string>('');

watch(selectedBrand, () => {
    const selectedBrandData = brandsData.value?.find(
        (brand) => brand.id === Number(selectedBrand.value),
    );

    provider.value = selectedBrandData?.provider || '';
});
</script>

<template>
    <Modal v-slot="{ close }">
        <div class="p-6">
            <h2 class="text-lg font-medium">Tambah Produk PPOB</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Buat produk PPOB baru dengan mengisi formulir di bawah ini.
            </p>

            <Form
                v-bind="store.form()"
                class="mt-6 space-y-6"
                @success="
                    () => {
                        toast.fire({
                            icon: 'success',
                            title: 'Produk PPOB berhasil dibuat.',
                        });
                        close();
                    }
                "
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="p_p_o_b_category_id">Kategori</Label>
                    <InputDescription>
                        Pilih kategori untuk produk PPOB ini.
                    </InputDescription>
                    <Select
                        name="p_p_o_b_category_id"
                        v-model="selectedCategory"
                        :disabled="isBrandsFetching"
                    >
                        <SelectTrigger
                            id="p_p_o_b_category_id"
                            class="mt-1 w-full"
                        >
                            <SelectValue placeholder="Pilih kategori" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="category in categories"
                                :key="category.id"
                                :value="String(category.id)"
                            >
                                {{ category.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.p_p_o_b_category_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="brand_id">Brand</Label>
                    <InputDescription>
                        Pilih brand untuk produk PPOB ini.
                    </InputDescription>
                    <Select name="p_p_o_b_brand_id" v-model="selectedBrand">
                        <SelectTrigger
                            id="p_p_o_b_brand_id"
                            class="mt-1 w-full"
                        >
                            <SelectValue placeholder="Pilih brand" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="brand in brandsData || []"
                                :key="brand.id"
                                :value="String(brand.id)"
                            >
                                {{ brand.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.p_p_o_b_brand_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Nama</Label>
                    <InputDescription> Nama produk PPOB. </InputDescription>
                    <Input
                        id="name"
                        name="name"
                        type="text"
                        class="mt-1 block w-full"
                        required
                        autofocus
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="provider">Provider</Label>
                    <InputDescription>
                        Pilih provider untuk produk PPOB ini.
                    </InputDescription>
                    <Select name="provider" v-model="provider">
                        <SelectTrigger id="provider" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih provider" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="digiflazz">
                                Digiflazz
                            </SelectItem>
                            <SelectItem value="gift"> Gift </SelectItem>
                            <SelectItem value="manual_topup">
                                Manual Topup
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.provider" />
                </div>

                <div class="grid gap-2">
                    <Label for="sku">SKU</Label>
                    <InputDescription>
                        Kode SKU (Stock Keeping Unit) untuk produk ini.
                    </InputDescription>
                    <Input
                        id="sku"
                        name="sku"
                        type="text"
                        class="mt-1 block w-full"
                        required
                    />
                    <InputError :message="errors.sku" />
                </div>

                <div class="grid gap-2">
                    <Label for="buy_price">Harga Beli</Label>
                    <InputDescription>
                        Harga beli produk PPOB.
                    </InputDescription>
                    <MoneyInput
                        id="buy_price"
                        name="buy_price"
                        :default-value="1000"
                    />
                    <InputError :message="errors.buy_price" />
                </div>

                <div class="grid gap-2">
                    <Label for="sell_price">Harga Jual</Label>
                    <InputDescription>
                        Harga jual produk PPOB.
                    </InputDescription>
                    <MoneyInput
                        id="sell_price"
                        name="sell_price"
                        :default-value="1200"
                    />
                    <InputError :message="errors.sell_price" />
                </div>

                <div class="grid gap-2">
                    <Label for="description">Deskripsi</Label>
                    <InputDescription>
                        Deskripsi singkat mengenai produk PPOB.
                    </InputDescription>
                    <Input
                        id="description"
                        name="description"
                        type="hidden"
                        :value="description"
                    />
                    <QuilTextEditor
                        @update:content="
                            (value) => {
                                description = value;
                            }
                        "
                    />
                    <InputError :message="errors.description" />
                </div>

                <div class="grid gap-2">
                    <Label for="logo">Gambar</Label>
                    <InputDescription>
                        Unggah gambar produk PPOB (Maks. 5MB).
                    </InputDescription>
                    <ImageUploadPreview
                        input-id="image"
                        input-name="image"
                        label=""
                        description="Unggah gambar produk PPOB Anda di sini."
                        accept="image/*"
                        :max-size="5"
                        preview-height="200px"
                        :errors="errors.image"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="delay">Delay</Label>
                    <InputDescription>
                        Apakah produk ini memiliki jeda proses? Produk delay
                        memerlukan waktu pemrosesan lebih lama.
                    </InputDescription>
                    <Select name="delay" default-value="1">
                        <SelectTrigger id="delay" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih tipe pemrosesan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="1">Delay</SelectItem>
                            <SelectItem value="0">Instan</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.delay" />
                </div>

                <div class="grid gap-2">
                    <Label for="status">Status</Label>
                    <InputDescription> Pilih status produk. </InputDescription>
                    <Select name="status" default-value="1">
                        <SelectTrigger id="status" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="1">Aktif</SelectItem>
                            <SelectItem value="0">Tidak Aktif</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.status" />
                </div>

                <div class="flex justify-end gap-4">
                    <Button :disabled="processing" type="submit">
                        <Save />
                        Simpan Perubahan
                    </Button>
                </div>
            </Form>
        </div>
    </Modal>
</template>
