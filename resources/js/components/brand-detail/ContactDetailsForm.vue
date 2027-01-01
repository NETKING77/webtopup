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
        id="step-contact"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/50 bg-card/60 shadow-xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/50 bg-card"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                3
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                Detail Kontak
            </h2>
        </div>

        <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
            <div>
                <Label for="name" class="text-xs font-medium text-foreground">
                    Nama
                </Label>
                <Input
                    id="name"
                    :model-value="name"
                    placeholder="Nama lengkap"
                    class="mt-1.5 h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                    @update:model-value="emit('update:name', $event)"
                />
                <InputError :message="formErrors.name" class="mt-1" />
            </div>
            <div>
                <Label for="phone" class="text-xs font-medium text-foreground">
                    No. WhatsApp
                </Label>
                <Input
                    id="phone"
                    :model-value="phone"
                    type="tel"
                    placeholder="08xxxxxxxxxx"
                    class="mt-1.5 h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                    @update:model-value="emit('update:phone', $event)"
                />
                <InputError :message="formErrors.phone" class="mt-1" />
                <InputDescription class="sm:col-span-2">
                    * Jika ada kendala, kami akan menghubungi nomor WA kamu
                    diatas.
                </InputDescription>
            </div>
            <div class="sm:col-span-2">
                <Label for="email" class="text-xs font-medium text-foreground">
                    Email (Opsional)
                </Label>
                <Input
                    id="email"
                    :model-value="email"
                    type="email"
                    placeholder="email@contoh.com"
                    class="mt-1.5 h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                    @update:model-value="emit('update:email', $event)"
                />
                <InputError :message="formErrors.email" class="mt-1" />
                <InputDescription class="sm:col-span-2">
                    * Bukti transaksi akan dikirim ke email di atas jika diisi.
                </InputDescription>
            </div>
        </div>
    </section>
</template>
