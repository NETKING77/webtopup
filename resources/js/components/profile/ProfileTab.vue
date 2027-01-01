<script setup lang="ts">
import ProfileController from '@/actions/App/Http/Controllers/Main/ProfileController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useLocale } from '@/composables/useLocale';
import { useSwal } from '@/composables/useSwal';
import { send } from '@/routes/verification';
import { Form, Link, usePage } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
}>();

const page = usePage();
const user = page.props.auth.user;

const { toast } = useSwal();
const { t } = useLocale();
</script>

<template>
    <div
        class="rounded-lg border border-border/50 bg-card p-4 shadow-sm sm:p-6"
    >
        <h2 class="mb-5 text-base font-bold text-foreground sm:mb-6 sm:text-lg">
            {{ t('profile.updateProfileTitle') }}
        </h2>

        <Form
            v-bind="ProfileController.update.form()"
            :onSuccess="
                () =>
                    toast.fire({
                        icon: 'success',
                        title: t('profile.profileUpdatedToast'),
                    })
            "
            class="space-y-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">{{ t('profile.name') }}</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    :placeholder="t('profile.fullNamePlaceholder')"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ t('profile.emailAddress') }}</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    :placeholder="t('profile.emailPlaceholder')"
                />
                <InputError :message="errors.email" />
            </div>

            <div v-if="mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-2 text-sm text-muted-foreground">
                    {{ t('profile.emailUnverified') }}
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        {{ t('profile.resendVerification') }}
                    </Link>
                </p>

                <div
                    v-if="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    {{ t('profile.verificationSent') }}
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="phone">{{ t('profile.phoneNumber') }}</Label>
                <Input
                    id="phone"
                    type="tel"
                    inputmode="tel"
                    name="phone"
                    :default-value="user.phone"
                    required
                    autocomplete="tel"
                    :placeholder="t('profile.phonePlaceholder')"
                />
                <InputError :message="errors.phone" />
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing">{{ t('profile.save') }}</Button>
            </div>
        </Form>
    </div>
</template>
