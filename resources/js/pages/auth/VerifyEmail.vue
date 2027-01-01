<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { useLocale } from '@/composables/useLocale';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { verify as verifyOtp } from '@/routes/verification/otp';
import { Form, Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    status?: string;
    email?: string;
}>();

const { t } = useLocale();
const code = ref<string>('');

const description = computed(() =>
    props.email
        ? t('auth.verifyDescWithEmail', { email: props.email })
        : t('auth.verifyDescNoEmail'),
);
</script>

<template>
    <AuthLayout :title="t('auth.verifyTitle')" :description="description">
        <Head :title="t('auth.verifyHead')" />

        <div class="space-y-6">
            <div
                v-if="status === 'verification-link-sent'"
                class="text-center text-sm font-medium text-green-600 dark:text-green-400"
            >
                {{ t('auth.otpResent') }}
            </div>

            <Form
                v-bind="verifyOtp.form()"
                class="space-y-4"
                reset-on-error
                @error="code = ''"
                v-slot="{ errors, processing }"
            >
                <input type="hidden" name="code" :value="code" />

                <div
                    class="flex flex-col items-center justify-center space-y-3 text-center"
                >
                    <div class="flex w-full items-center justify-center">
                        <InputOTP
                            id="otp"
                            v-model="code"
                            :maxlength="6"
                            :disabled="processing"
                            autofocus
                        >
                            <InputOTPGroup>
                                <InputOTPSlot
                                    v-for="index in 6"
                                    :key="index"
                                    :index="index - 1"
                                />
                            </InputOTPGroup>
                        </InputOTP>
                    </div>
                    <InputError :message="errors.code" />
                </div>

                <Button
                    type="submit"
                    class="w-full"
                    :disabled="processing || code.length !== 6"
                    data-test="verify-otp-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.verifyOtpButton') }}
                </Button>
            </Form>

            <Form
                v-bind="send.form()"
                class="space-y-4 text-center"
                v-slot="{ processing }"
            >
                <p class="text-xs text-muted-foreground">
                    {{ t('auth.otpNotice') }}
                </p>

                <Button
                    type="submit"
                    :disabled="processing"
                    variant="secondary"
                    class="w-full"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.resendOtpButton') }}
                </Button>

                <TextLink
                    :href="logout()"
                    as="button"
                    class="mx-auto block text-sm"
                >
                    {{ t('auth.logout') }}
                </TextLink>
            </Form>
        </div>
    </AuthLayout>
</template>
