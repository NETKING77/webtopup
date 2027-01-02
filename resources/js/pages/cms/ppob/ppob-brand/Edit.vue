<script setup lang="ts">
import { update } from '@/actions/App/Http/Controllers/Cms/PPOB/PPOBBrandController';
import ImageUploadPreview from '@/components/ImageUploadPreview.vue';
import InputDescription from '@/components/InputDescription.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import QuilTextEditor from '@/components/ui/quil-editor/QuilTextEditor.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useSwal } from '@/composables/useSwal';
import { PPOBBrandDataItem, PPOBCategoryDataItem } from '@/types/cms/ppob';
import { Form } from '@inertiajs/vue3';
import { Modal } from '@inertiaui/modal-vue';
import { Plus, Save, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    categories: PPOBCategoryDataItem[];
    brand: PPOBBrandDataItem;
}>();

const { toast } = useSwal();

// Description state
const description = ref<string>(props.brand.description || '');

// Settings type state
const settingsType = ref<string>(props.brand.settings?.type || 'id');
// Server list state
const serverList = ref<string[]>(
    props.brand.settings?.servers ? props.brand.settings.servers : [],
);

// Add server function
const addServer = async () => {
    const result = prompt('Masukkan nama server:');

    serverList.value.push(result ? result : 'Server Baru');
};

// Delete server function
const deleteServer = (index: number) => {
    serverList.value.splice(index, 1);
};
</script>

<template>
    <Modal v-slot="{ close }">
        <div class="p-6">
            <h2 class="text-lg font-medium">Edit Brand PPOB</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Ubah detail Brand PPOB melalui formulir di bawah ini.
            </p>

            <Form
                v-bind="update.form({ brand: brand.slug })"
                class="mt-6 space-y-6"
                @success="
                    () => {
                        toast.fire({
                            icon: 'success',
                            title: 'Brand PPOB berhasil diperbarui.',
                        });
                        close();
                    }
                "
                v-slot="{ errors, processing }"
            >
                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 md:gap-6">
                    <div class="grid gap-2">
                        <Label for="p_p_o_b_category_id">Kategori</Label>
                        <InputDescription>
                            Pilih kategori untuk Brand PPOB ini.
                        </InputDescription>
                        <Select
                            name="p_p_o_b_category_id"
                            :default-value="String(brand.p_p_o_b_category_id)"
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
                        <Label for="name">Nama</Label>
                        <InputDescription> Nama Brand PPOB. </InputDescription>
                        <Input
                            id="name"
                            name="name"
                            type="text"
                            class="mt-1 block w-full"
                            required
                            autofocus
                            :default-value="brand.name"
                        />
                        <InputError :message="errors.name" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="provider">Provider</Label>
                    <InputDescription>
                        Pilih provider untuk Brand PPOB ini.
                    </InputDescription>
                    <Select
                        name="provider"
                        :default-value="brand.provider || 'digiflazz'"
                    >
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
                    <Label for="description">Deskripsi</Label>
                    <InputDescription>
                        Deskripsi singkat mengenai Brand PPOB.
                    </InputDescription>
                    <Input
                        id="description"
                        name="description"
                        type="hidden"
                        :value="description"
                    />
                    <QuilTextEditor
                        :content="description"
                        @update:content="
                            (value) => {
                                description = value;
                            }
                        "
                    />
                    <InputError :message="errors.description" />
                </div>

                <div class="grid gap-2">
                    <Label for="image">Gambar Cover (2:3)</Label>
                    <InputDescription>
                        Unggah gambar cover katalog rasio 2:3 (Maks. 5MB).
                    </InputDescription>
                    <ImageUploadPreview
                        input-id="image"
                        input-name="image"
                        label=""
                        description="Unggah gambar cover katalog Anda di sini."
                        accept="image/*"
                        :max-size="5"
                        preview-height="200px"
                        :errors="errors.image"
                        :initial-preview="brand.image"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="thumbnail">Thumbnail Persegi (1:1)</Label>
                    <InputDescription>
                        Opsional — dipakai di card Trending dan halaman detail
                        transaksi (rasio 1:1, Maks. 5MB). Jika kosong, otomatis
                        memakai Gambar Cover.
                    </InputDescription>
                    <ImageUploadPreview
                        input-id="thumbnail"
                        input-name="thumbnail"
                        remove-input-name="remove_thumbnail"
                        label=""
                        description="Unggah thumbnail persegi (1:1) di sini."
                        accept="image/*"
                        :max-size="5"
                        preview-height="200px"
                        :errors="errors.thumbnail"
                        :initial-preview="brand.thumbnail"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="trending_background">
                        Background Card Trending
                    </Label>
                    <InputDescription>
                        Opsional — unggah gambar background khusus untuk card
                        Trending (Maks. 5MB). Jika kosong, memakai background
                        default.
                    </InputDescription>
                    <ImageUploadPreview
                        input-id="trending_background"
                        input-name="trending_background"
                        remove-input-name="remove_trending_background"
                        label=""
                        description="Unggah gambar background card Trending di sini."
                        accept="image/*"
                        :max-size="5"
                        preview-height="200px"
                        :errors="errors.trending_background"
                        :initial-preview="brand.trending_background"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="banner">Banner</Label>
                    <InputDescription>
                        Unggah banner Brand PPOB (Maks. 5MB).
                    </InputDescription>
                    <ImageUploadPreview
                        input-id="banner"
                        input-name="banner"
                        label=""
                        description="Unggah banner Brand PPOB Anda di sini."
                        accept="image/*"
                        :max-size="5"
                        preview-height="200px"
                        :errors="errors.banner"
                        :initial-preview="brand.banner"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="default_product_image"
                        >Gambar Produk Default</Label
                    >
                    <InputDescription>
                        Unggah gambar produk default untuk Brand PPOB ini (Maks.
                        2MB).
                    </InputDescription>
                    <ImageUploadPreview
                        input-id="default_product_image"
                        input-name="default_product_image"
                        label=""
                        description="Unggah gambar produk default Anda di sini."
                        accept="image/*"
                        :max-size="2"
                        preview-height="200px"
                        :errors="errors.default_product_image"
                        :initial-preview="brand.default_product_image"
                    />
                </div>

                <div class="grid grid-cols-1 gap-2 md:grid-cols-2 md:gap-6">
                    <div class="grid gap-2">
                        <Label for="featured">Unggulan</Label>
                        <InputDescription>
                            Apakah brand ini termasuk unggulan?
                        </InputDescription>
                        <Select
                            name="featured"
                            :default-value="brand.featured ? '1' : '0'"
                        >
                            <SelectTrigger id="featured" class="mt-1 w-full">
                                <SelectValue
                                    placeholder="Apakah brand ini unggulan?"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="1">Ya</SelectItem>
                                <SelectItem value="0">Tidak</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="errors.featured" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="order">Urutan</Label>
                        <InputDescription>
                            Urutan tampilan brand pada daftar.
                        </InputDescription>
                        <Input
                            id="order"
                            name="order"
                            type="number"
                            class="mt-1 block w-full"
                            required
                            autofocus
                            :default-value="brand.order"
                        />
                        <InputError :message="errors.order" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="settings.type">Tipe Checkout</Label>
                    <InputDescription>
                        Pilih tipe input akun untuk Brand PPOB ini.
                    </InputDescription>
                    <Select
                        name="settings[type]"
                        v-model="settingsType"
                        :default-value="settingsType"
                    >
                        <SelectTrigger id="settings.type" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih tipe" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="id">ID</SelectItem>
                            <SelectItem value="id+server">ID+Server</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors['settings.type']" />
                </div>

                <div class="grid gap-2">
                    <Label for="settings.label_id">Label ID</Label>
                    <InputDescription>
                        Label untuk kolom ID pada Brand PPOB ini.
                    </InputDescription>
                    <Input
                        id="settings.label_id"
                        name="settings[label_id]"
                        type="text"
                        class="mt-1 block w-full"
                        required
                        autofocus
                        :default-value="brand.settings?.label_id || 'ID'"
                    />
                    <InputError :message="errors['settings.label_id']" />
                </div>

                <div class="grid gap-2" v-if="settingsType === 'id+server'">
                    <Label for="settings.label_server">Label Server</Label>
                    <InputDescription>
                        Label untuk kolom Server pada Brand PPOB ini.
                    </InputDescription>
                    <Input
                        id="settings.label_server"
                        name="settings[label_server]"
                        type="text"
                        class="mt-1 block w-full"
                        required
                        autofocus
                        :default-value="
                            brand.settings?.label_server || 'Server'
                        "
                    />
                    <InputError :message="errors['settings.label_server']" />
                </div>

                <div class="grid gap-2" v-if="settingsType === 'id+server'">
                    <Label for="settings.server_list">Daftar Server</Label>
                    <InputDescription>
                        Kelola daftar server untuk Brand PPOB ini.
                    </InputDescription>

                    <!-- Hidden input to submit server list -->
                    <Input
                        v-for="(server, index) in serverList"
                        :key="index"
                        name="settings[servers][]"
                        type="hidden"
                        :default-value="server"
                    />

                    <!-- Add Server Button -->
                    <div class="mb-2 flex justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addServer"
                        >
                            <Plus class="mr-2 h-4 w-4" />
                            Tambah Server
                        </Button>
                    </div>

                    <!-- Server List Table -->
                    <div class="overflow-x-auto rounded-md border">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b bg-muted/50">
                                    <th
                                        class="px-4 py-3 text-left text-sm font-medium"
                                    >
                                        No
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-sm font-medium"
                                    >
                                        Nama Server
                                    </th>
                                    <th
                                        class="px-4 py-3 text-right text-sm font-medium"
                                    >
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-if="serverList.length === 0"
                                    class="border-b"
                                >
                                    <td
                                        colspan="3"
                                        class="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        Belum ada server yang ditambahkan. Klik
                                        "Tambah Server" untuk menambahkan.
                                    </td>
                                </tr>
                                <tr
                                    v-for="(server, index) in serverList"
                                    :key="index"
                                    class="border-b transition-colors hover:bg-muted/50"
                                >
                                    <td class="px-4 py-3 text-sm">
                                        {{ index + 1 }}
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        {{ server }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            @click="deleteServer(index)"
                                        >
                                            <Trash2
                                                class="h-4 w-4 text-destructive"
                                            />
                                        </Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <InputError :message="errors['settings.server_list']" />
                </div>

                <div class="grid gap-2">
                    <Label for="status">Status</Label>
                    <InputDescription> Pilih status brand. </InputDescription>
                    <Select name="status" :default-value="String(brand.status)">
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
                        <Save class="mr-2 h-4 w-4" />
                        Simpan Perubahan
                    </Button>
                </div>
            </Form>
        </div>
    </Modal>
</template>
