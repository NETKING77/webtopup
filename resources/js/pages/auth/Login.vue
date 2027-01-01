<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import TurnstileWidget from '@/components/TurnstileWidget.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useLocale } from '@/composables/useLocale';
import AuthBase from '@/layouts/AuthLayout.vue';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const page = usePage();
const { t } = useLocale();
const googleOAuthEnabled = computed(() =>
    Boolean(page.props.features?.google_oauth),
);
const turnstileEnabled = computed(() =>
    Boolean(page.props.turnstile?.site_key),
);
const turnstileToken = ref('');
const turnstileRef = ref<InstanceType<typeof TurnstileWidget> | null>(null);
</script>

<template>
    <AuthBase :title="t('auth.loginTitle')" :description="t('auth.loginDesc')">
        <Head :title="t('auth.loginHead')" />

        <div
            v-if="status"
            class="mb-4 text-center text-sm font-medium text-green-600"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            @error="turnstileRef?.reset()"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">{{ t('auth.emailAddress') }}</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        :placeholder="t('auth.emailPlaceholder')"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1"
                    >
                        <Label for="password">{{ t('auth.password') }}</Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-sm"
                            :tabindex="5"
                        >
                            {{ t('auth.forgotPasswordLink') }}
                        </TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        :placeholder="t('auth.passwordPlaceholder')"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>{{ t('auth.rememberMe') }}</span>
                    </Label>
                </div>

                <div
                    v-if="turnstileEnabled || errors.cf_turnstile_response"
                    class="grid gap-1"
                >
                    <TurnstileWidget
                        ref="turnstileRef"
                        v-model="turnstileToken"
                        action="login"
                    />
                    <InputError :message="errors.cf_turnstile_response" />
                </div>

                <Button
                    type="submit"
                    class="mt-2 w-full"
                    :tabindex="4"
                    :disabled="
                        processing || (turnstileEnabled && !turnstileToken)
                    "
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.loginButton') }}
                </Button>

                <template v-if="googleOAuthEnabled">
                    <div class="relative flex items-center justify-center">
                        <span class="w-full border-t border-border"></span>
                        <span
                            class="bg-background px-2 text-xs text-muted-foreground uppercase"
                        >
                            {{ t('auth.or') }}
                        </span>
                        <span class="w-full border-t border-border"></span>
                    </div>
                    <Button variant="outline" class="w-full" as-child>
                        <a href="/auth/google/redirect">
                            <svg class="mr-2 h-4 w-4" viewBox="0 0 24 24">
                                <path
                                    fill="currentColor"
                                    d="M21.35 11.1h-9.18v2.92h5.27c-.23 1.48-1.74 4.35-5.27 4.35-3.17 0-5.76-2.63-5.76-5.87s2.59-5.87 5.76-5.87c1.81 0 3.02.77 3.71 1.43l2.53-2.44C16.78 4.1 14.68 3.2 12.17 3.2 7.11 3.2 3 7.31 3 12.5s4.11 9.3 9.17 9.3c5.29 0 8.8-3.72 8.8-8.95 0-.6-.06-1.15-.16-1.75z"
                                />
                            </svg>
                            {{ t('auth.continueWithGoogle') }}
                        </a>
                    </Button>
                </template>
            </div>

            <div
                class="text-center text-sm text-muted-foreground"
                v-if="canRegister"
            >
                {{ t('auth.noAccount') }}
                <TextLink :href="register()" :tabindex="5">{{
                    t('auth.registerLink')
                }}</TextLink>
            </div>
        </Form>
    </AuthBase>
</template>
