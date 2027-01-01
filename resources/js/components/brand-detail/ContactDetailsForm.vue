<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import InputDescription from '../InputDescription.vue';
import InputError from '../InputError.vue';

defineProps<{
    email: string;
    name: string;
    phone: string;
    formErrors: any;
}>();

const emit = defineEmits<{
    'update:email': [value: string];
    'update:name': [value: string];
    'update:phone': [value: string];
}>();
</script>

<template>
    <section
        class="overflow-hidden rounded-xl border border-border/60 bg-card shadow-sm"
    >
        <div
            class="flex items-center gap-3 border-b border-border/60 bg-payment-category-header px-5 py-3.5"
        >
            <span
                class="bg-button-gradient flex size-7 shrink-0 items-center justify-center rounded-lg text-sm font-bold text-primary-foreground shadow-sm"
                >3</span
            >
            <h2 class="text-base font-bold tracking-wide text-foreground">
                Detail Kontak
            </h2>
        </div>

        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <div>
                <Label for="name">Nama</Label>
                <Input
                    id="name"
                    :model-value="name"
                    placeholder="Nama lengkap"
                    class="mt-1.5 bg-input/70"
                    @update:model-value="emit('update:name', $event)"
                />
                <InputError :message="formErrors.name" class="mt-1" />
            </div>
            <div>
                <Label for="phone">Nomor Telepon</Label>
                <Input
                    id="phone"
                    :model-value="phone"
                    type="tel"
                    placeholder="08xxxxxxxxxx"
                    class="mt-1.5 bg-input/70"
                    @update:model-value="emit('update:phone', $event)"
                />
                <InputError :message="formErrors.phone" class="mt-1" />
                <InputDescription class="sm:col-span-2">
                    * Jika ada kendala, kami akan menghubungi nomor WA kamu
                    diatas.
                </InputDescription>
            </div>
            <div class="sm:col-span-2">
                <Label for="email">Email (Opsional)</Label>
                <Input
                    id="email"
                    :model-value="email"
                    type="email"
                    placeholder="email@contoh.com"
                    class="mt-1.5 bg-input/70"
                    @update:model-value="emit('update:email', $event)"
                />
                <InputError :message="formErrors.email" class="mt-1" />
                <InputDescription class="sm:col-span-2">
                    * Kami akan mengirimkan notifikasi transaksi melalui email
                    jika kamu mengisi kolom ini.
                </InputDescription>
            </div>
        </div>
    </section>
</template>
