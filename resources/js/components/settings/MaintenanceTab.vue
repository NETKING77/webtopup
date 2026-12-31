<script setup lang="ts">
import ImageUploadPreview from '@/components/ImageUploadPreview.vue';
import InputError from '@/components/InputError.vue';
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
import { type SettingValue } from '@/types/cms/setting';
import { ref, watch } from 'vue';

const props = defineProps<{
    setting?: SettingValue;
    errors: Record<string, string>;
}>();

const maintenanceDescriptionContent = ref(
    props.setting?.maintenance_description || '',
);

watch(
    () => props.setting?.maintenance_description,
    (newVal) => {
        if (newVal) maintenanceDescriptionContent.value = newVal;
    },
);
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-6 md:grid-cols-2">
            <div class="grid gap-2">
                <Label for="maintenance_status">Status Pemeliharaan</Label>
                <Select
                    name="value[maintenance_status]"
                    :default-value="setting?.maintenance_status || 'inactive'"
                >
                    <SelectTrigger id="maintenance_status" class="mt-1 w-full">
                        <SelectValue placeholder="Pilih status pemeliharaan" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="active">Aktif</SelectItem>
                        <SelectItem value="inactive">Nonaktif</SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="errors['value.maintenance_status']" />
            </div>

            <div class="grid gap-2">
                <Label for="maintenance_title">Judul Pemeliharaan</Label>
                <Input
                    id="maintenance_title"
                    name="value[maintenance_title]"
                    :default-value="setting?.maintenance_title"
                    placeholder="contoh: Sistem Sedang Pemeliharaan"
                />
                <InputError :message="errors['value.maintenance_title']" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="maintenance_description">Deskripsi Pemeliharaan</Label>
            <QuilTextEditor
                :content="maintenanceDescriptionContent"
                @update:content="maintenanceDescriptionContent = $event"
            />
            <input
                type="hidden"
                name="value[maintenance_description]"
                :value="maintenanceDescriptionContent"
            />
            <InputError :message="errors['value.maintenance_description']" />
        </div>

        <ImageUploadPreview
            input-id="maintenance_image"
            input-name="value[maintenance_image]"
            label="Gambar Pemeliharaan"
            description="Unggah gambar pemeliharaan (PNG, JPG, atau SVG maks. 10MB)"
            :max-size="10"
            preview-height="150px"
            :initial-preview="setting?.maintenance_image || ''"
            :errors="errors['value.maintenance_image']"
        />
    </div>
</template>
