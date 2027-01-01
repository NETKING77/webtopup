<script setup lang="ts">
import ImageUploadPreview from '@/components/ImageUploadPreview.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { type SettingValue } from '@/types/cms/setting';

defineProps<{
    setting?: SettingValue;
    errors: Record<string, string>;
}>();
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-5 sm:grid-cols-2 sm:gap-6 xl:grid-cols-4">
            <div class="grid gap-2">
                <Label for="manual_transfer_type">Tipe</Label>
                <Select
                    name="value[manual_transfer_type]"
                    :default-value="setting?.manual_transfer_type"
                >
                    <SelectTrigger
                        id="manual_transfer_type"
                        class="mt-1 w-full"
                    >
                        <SelectValue placeholder="Pilih tipe" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="rekening">Rekening</SelectItem>
                        <SelectItem value="qris">QRIS</SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="errors['value.manual_transfer_type']" />
            </div>

            <div class="grid gap-2">
                <Label for="manual_transfer_bank">Nama Bank</Label>
                <Input
                    id="manual_transfer_bank"
                    name="value[manual_transfer_bank]"
                    :default-value="setting?.manual_transfer_bank"
                    placeholder="contoh: Bank BCA, Bank Mandiri"
                />
                <InputError :message="errors['value.manual_transfer_bank']" />
            </div>

            <div class="grid gap-2">
                <Label for="manual_transfer_account_name"
                    >Nama Pemilik Rekening</Label
                >
                <Input
                    id="manual_transfer_account_name"
                    name="value[manual_transfer_account_name]"
                    :default-value="setting?.manual_transfer_account_name"
                    placeholder="Nama pemilik rekening"
                />
                <InputError
                    :message="errors['value.manual_transfer_account_name']"
                />
            </div>

            <div class="grid gap-2">
                <Label for="manual_transfer_account_number"
                    >Nomor Rekening</Label
                >
                <Input
                    id="manual_transfer_account_number"
                    name="value[manual_transfer_account_number]"
                    :default-value="setting?.manual_transfer_account_number"
                    placeholder="Nomor rekening"
                />
                <InputError
                    :message="errors['value.manual_transfer_account_number']"
                />
            </div>
        </div>

        <!-- Bank Logo Upload -->
        <ImageUploadPreview
            input-id="manual_transfer_bank_logo"
            input-name="value[manual_transfer_bank_logo]"
            label="Logo Bank"
            description="Unggah logo bank (PNG atau JPG, maks. 10MB)"
            :max-size="10"
            preview-height="150px"
            :initial-preview="setting?.manual_transfer_bank_logo || ''"
            :errors="errors['value.manual_transfer_bank_logo']"
        />
    </div>
</template>
