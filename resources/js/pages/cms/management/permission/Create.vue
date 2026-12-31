<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Cms/Management/PermissionController';
import InputDescription from '@/components/InputDescription.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useSwal } from '@/composables/useSwal';
import { Form } from '@inertiajs/vue3';
import { Modal } from '@inertiaui/modal-vue';
import { Save } from 'lucide-vue-next';

const { toast } = useSwal();
</script>

<template>
    <Modal v-slot="{ close }">
        <div class="p-6">
            <h2 class="text-lg font-medium">Tambah Hak Akses</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Buat hak akses baru yang dapat diberikan kepada role atau
                pengguna.
            </p>

            <Form
                v-bind="store.form()"
                class="mt-6 space-y-6"
                @success="
                    () => {
                        toast.fire({
                            icon: 'success',
                            title: 'Hak akses berhasil dibuat.',
                        });
                        close();
                    }
                "
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name">Nama</Label>
                    <InputDescription>
                        Nama hak akses (misal: 'admin', 'editor').
                    </InputDescription>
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
                    <Label for="guard_name">Nama Guard</Label>
                    <InputDescription>
                        Nama guard untuk hak akses, biasanya 'web' atau 'api'.
                    </InputDescription>
                    <Select name="guard_name" default-value="api">
                        <SelectTrigger id="guard_name" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih guard" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="web">web</SelectItem>
                            <SelectItem value="api">api</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.guard_name" />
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
