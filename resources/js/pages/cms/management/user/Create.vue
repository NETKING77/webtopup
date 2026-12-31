<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Cms/Management/UserController';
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
import { RoleDataItem } from '@/types/cms/management';
import { Form } from '@inertiajs/vue3';
import { Modal } from '@inertiaui/modal-vue';
import { Save } from 'lucide-vue-next';

defineProps<{
    roles: RoleDataItem[];
}>();

const { toast } = useSwal();
</script>

<template>
    <Modal v-slot="{ close }">
        <div class="p-6">
            <h2 class="text-lg font-medium">Tambah Pengguna</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Buat pengguna baru untuk aplikasi.
            </p>

            <Form
                v-bind="store.form()"
                class="mt-6 space-y-6"
                @success="
                    () => {
                        toast.fire({
                            icon: 'success',
                            title: 'Pengguna berhasil dibuat.',
                        });
                        close();
                    }
                "
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="role">Role</Label>
                    <InputDescription>
                        Pilih role untuk pengguna (misal: 'admin', 'editor').
                    </InputDescription>
                    <Select name="role">
                        <SelectTrigger id="role" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih role" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.name"
                            >
                                {{ role.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.role" />
                </div>

                <div class="grid gap-2">
                    <Label for="name">Nama</Label>
                    <InputDescription>
                        Nama lengkap atau username pengguna.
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
                    <Label for="guard_name">Email</Label>
                    <InputDescription>
                        Alamat email pengguna.
                    </InputDescription>
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        class="mt-1 block w-full"
                        required
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">No. Telepon</Label>
                    <InputDescription>
                        Nomor telepon pengguna.
                    </InputDescription>
                    <Input
                        id="phone"
                        name="phone"
                        type="text"
                        class="mt-1 block w-full"
                    />
                    <InputError :message="errors.phone" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Kata Sandi</Label>
                    <InputDescription>
                        Kata sandi untuk akun pengguna.
                    </InputDescription>
                    <Input
                        id="password"
                        name="password"
                        type="password"
                        class="mt-1 block w-full"
                        required
                        autocomplete="new-password"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">
                        Konfirmasi Kata Sandi
                    </Label>
                    <InputDescription>
                        Konfirmasi kata sandi untuk akun pengguna.
                    </InputDescription>
                    <Input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        class="mt-1 block w-full"
                        required
                        autocomplete="new-password"
                    />
                    <InputError :message="errors.password_confirmation" />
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
