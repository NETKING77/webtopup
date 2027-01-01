<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Cms/Web/VoucherController';
import InputDescription from '@/components/InputDescription.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import MoneyInput from '@/components/ui/money-input/MoneyInput.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { useSwal } from '@/composables/useSwal';
import { Form } from '@inertiajs/vue3';
import { Modal } from '@inertiaui/modal-vue';
import { Save } from 'lucide-vue-next';
import { ref } from 'vue';

const { toast } = useSwal();

const type = ref<string>('FIXED_AMOUNT');
</script>

<template>
    <Modal v-slot="{ close }">
        <div class="p-6">
            <h2 class="text-lg font-medium">Tambah Voucher</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Buat voucher baru dengan mengisi formulir di bawah ini.
            </p>

            <Form
                v-bind="store.form()"
                class="mt-6 space-y-6"
                @success="
                    () => {
                        toast.fire({
                            icon: 'success',
                            title: 'Voucher berhasil dibuat.',
                        });
                        close();
                    }
                "
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="code">Kode</Label>
                    <InputDescription
                        >Kode unik untuk voucher.</InputDescription
                    >
                    <Input
                        id="code"
                        name="code"
                        placeholder="PROMO2025"
                        required
                        autofocus
                    />
                    <InputError :message="errors.code" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Nama</Label>
                    <InputDescription>Nama tampilan voucher.</InputDescription>
                    <Input
                        id="name"
                        name="name"
                        placeholder="Voucher Promo Spesial"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="description">Deskripsi (Opsional)</Label>
                    <InputDescription
                        >Deskripsi singkat mengenai voucher.</InputDescription
                    >
                    <Textarea
                        id="description"
                        name="description"
                        placeholder="Dapatkan diskon 20% untuk semua produk."
                    />
                    <InputError :message="errors.description" />
                </div>

                <div class="grid gap-2">
                    <Label for="type">Tipe</Label>
                    <InputDescription>Pilih tipe diskon.</InputDescription>
                    <!-- We use a hidden input for the actual form submission -->
                    <input type="hidden" name="type" :value="type" />
                    <Select
                        :default-value="type"
                        @update:model-value="(val) => (type = val)"
                    >
                        <SelectTrigger id="type" class="w-full">
                            <SelectValue placeholder="Pilih tipe" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="FIXED_AMOUNT"
                                >Nominal Tetap</SelectItem
                            >
                            <SelectItem value="PERCENTAGE"
                                >Persentase</SelectItem
                            >
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.type" />
                </div>

                <div v-if="type === 'FIXED_AMOUNT'" class="grid gap-2">
                    <Label for="fixed_amount">Nominal Tetap</Label>
                    <InputDescription
                        >Jumlah diskon nominal tetap.</InputDescription
                    >
                    <MoneyInput
                        id="fixed_amount"
                        name="fixed_amount"
                        :default-value="10000"
                    />
                    <InputError :message="errors.fixed_amount" />
                </div>

                <div v-if="type === 'PERCENTAGE'" class="grid gap-2">
                    <Label for="percentage">Persentase</Label>
                    <InputDescription
                        >Persentase diskon (0-100).</InputDescription
                    >
                    <Input
                        id="percentage"
                        name="percentage"
                        type="number"
                        step="0.01"
                        placeholder="20"
                    />
                    <InputError :message="errors.percentage" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="start_date">Tanggal Mulai (Opsional)</Label>
                        <Input
                            id="start_date"
                            name="start_date"
                            type="datetime-local"
                        />
                        <InputError :message="errors.start_date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="end_date"
                            >Tanggal Berakhir (Opsional)</Label
                        >
                        <Input
                            id="end_date"
                            name="end_date"
                            type="datetime-local"
                        />
                        <InputError :message="errors.end_date" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="min_purchase_amount"
                            >Minimal Pembelian (Opsional)</Label
                        >
                        <InputDescription
                            >Minimal pembelian untuk menggunakan
                            voucher.</InputDescription
                        >
                        <MoneyInput
                            id="min_purchase_amount"
                            name="min_purchase_amount"
                            :default-value="0"
                        />
                        <InputError :message="errors.min_purchase_amount" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="usage_limit"
                            >Batas Penggunaan (Opsional)</Label
                        >
                        <InputDescription
                            >Total batas penggunaan (0 untuk tanpa
                            batas).</InputDescription
                        >
                        <MoneyInput
                            id="usage_limit"
                            name="usage_limit"
                            :default-value="0"
                        />
                        <InputError :message="errors.usage_limit" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="status">Status</Label>
                    <InputDescription>Pilih status voucher.</InputDescription>
                    <Select name="status" default-value="1">
                        <SelectTrigger id="status" class="w-full">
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
