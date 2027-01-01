<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/composables/useLocale';
import { Info } from 'lucide-vue-next';
import InputError from '../InputError.vue';

const { t } = useLocale();

withDefaults(
    defineProps<{
        email: string;
        name: string;
        phone: string;
        formErrors: any;
        stepNumber?: number;
    }>(),
    {
        stepNumber: 4,
    },
);

const emit = defineEmits<{
    'update:email': [value: string];
    'update:name': [value: string];
    'update:phone': [value: string];
}>();
</script>

<template>
    <section
        id="step-contact"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 shadow-2xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                {{ stepNumber }}
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                {{ t('brand.stepContact') }}
            </h2>
        </div>

        <div class="flex flex-col gap-3.5 p-4">
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div>
                    <Label
                        for="name"
                        class="text-xs font-medium text-foreground"
                    >
                        {{ t('brand.name') }}
                    </Label>
                    <Input
                        id="name"
                        :model-value="name"
                        :placeholder="t('brand.fullNamePlaceholder')"
                        class="mt-1.5 h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                        @update:model-value="
                            emit('update:name', String($event))
                        "
                    />
                    <InputError :message="formErrors.name" class="mt-1" />
                </div>

                <div>
                    <Label
                        for="email"
                        class="text-xs font-medium text-foreground"
                    >
                        {{ t('brand.email') }}
                    </Label>
                    <Input
                        id="email"
                        :model-value="email"
                        type="email"
                        placeholder="example@gmail.com"
                        class="mt-1.5 h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                        @update:model-value="
                            emit('update:email', String($event))
                        "
                    />
                    <InputError :message="formErrors.email" class="mt-1" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <Label for="phone" class="text-xs font-medium text-foreground">
                    {{ t('brand.whatsapp') }}
                </Label>
                <div class="flex w-full items-stretch">
                    <span
                        aria-hidden="true"
                        class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-s-lg border border-r-0 border-border bg-secondary/70 px-3 text-xs font-medium text-foreground"
                    >
                        <span
                            class="flex h-3.5 w-5 overflow-hidden rounded-[2px] ring-1 ring-border/60"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 513 342"
                                class="size-full"
                            >
                                <path fill="#FFF" d="M0 0h513v342H0z" />
                                <path fill="#E00" d="M0 0h513v171H0z" />
                            </svg>
                        </span>
                        <span class="text-[11px] text-muted-foreground">
                            ID
                        </span>
                    </span>
                    <Input
                        id="phone"
                        :model-value="phone"
                        type="tel"
                        inputmode="numeric"
                        placeholder="08XXXXXXXXXX / 628XXXXXXXXXX"
                        class="h-9 rounded-s-none rounded-e-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:z-10 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                        @update:model-value="
                            emit('update:phone', String($event))
                        "
                    />
                </div>
                <InputError :message="formErrors.phone" />
                <span class="text-[11px] text-muted-foreground italic">
                    {{ t('brand.phoneHint') }}
                </span>
            </div>

            <p
                class="flex items-center gap-2 rounded-lg bg-storefront-card-header/80 px-3.5 py-2.5 text-xs text-card-foreground"
            >
                <Info aria-hidden="true" class="size-4 shrink-0 text-primary" />
                <span>{{ t('brand.receiptEmailHint') }}</span>
            </p>
        </div>
    </section>
</template>
