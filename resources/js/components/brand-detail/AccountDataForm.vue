<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useLocale } from '@/composables/useLocale';
import { Info, Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';
import InputError from '../InputError.vue';

const props = defineProps<{
    inputType: 'id' | 'id+server';
    labelId: string;
    labelServer: string;
    serverOptions: string[];
    accountId: string;
    serverId: string;
    formErrors: any;
    resolvedUsername?: string | null;
    checkError?: string | null;
    isLoadingCheck?: boolean;
}>();

const emit = defineEmits<{
    'update:accountId': [value: string];
    'update:serverId': [value: string];
}>();

const hasServerDropdown = computed(
    () => props.inputType === 'id+server' && props.serverOptions.length > 0,
);

const { t } = useLocale();
</script>

<template>
    <section
        id="step-account"
        class="relative scroll-mt-24 overflow-hidden rounded-xl border border-border/40 bg-storefront-card/50 shadow-2xl md:scroll-mt-[7.5rem]"
    >
        <!-- Flush Square Step Header -->
        <div
            class="flex items-center overflow-hidden rounded-t-xl border-b border-border/40 bg-storefront-card-header"
        >
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center bg-primary text-sm font-bold text-primary-foreground"
            >
                1
            </div>
            <h2 class="px-4 py-2 text-sm/6 font-semibold text-card-foreground">
                {{ t('brand.stepAccount') }}
            </h2>
        </div>

        <div class="p-4">
            <div
                class="grid gap-3 sm:gap-4"
                :class="
                    inputType === 'id+server'
                        ? 'grid-cols-1 min-[340px]:grid-cols-2'
                        : ''
                "
            >
                <!-- ID Input -->
                <div>
                    <div class="flex items-center gap-1.5 pb-2">
                        <Label
                            :for="'account-id'"
                            class="text-xs font-medium text-foreground"
                        >
                            {{ labelId }}
                        </Label>
                        <Info
                            aria-hidden="true"
                            class="size-3.5 text-muted-foreground"
                        />
                    </div>
                    <Input
                        id="account-id"
                        :model-value="accountId"
                        :placeholder="t('brand.enterField', { field: labelId })"
                        class="h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                        :disabled="isLoadingCheck"
                        @update:model-value="
                            emit('update:accountId', String($event))
                        "
                    />
                    <InputError :message="formErrors.account_id" class="mt-1" />
                </div>

                <!-- Server Input/Dropdown (conditional) -->
                <div v-if="inputType === 'id+server'">
                    <div class="flex items-center gap-1.5 pb-2">
                        <Label
                            :for="'server-id'"
                            class="text-xs font-medium text-foreground"
                        >
                            {{ labelServer }}
                        </Label>
                        <Info
                            aria-hidden="true"
                            class="size-3.5 text-muted-foreground"
                        />
                    </div>

                    <!-- Dropdown if servers available -->
                    <Select
                        v-if="hasServerDropdown"
                        :model-value="serverId"
                        @update:model-value="
                            emit('update:serverId', String($event))
                        "
                    >
                        <SelectTrigger
                            id="server-id"
                            class="h-9 rounded-lg border-border bg-input text-xs"
                            :disabled="isLoadingCheck"
                        >
                            <SelectValue
                                :placeholder="
                                    t('brand.selectField', {
                                        field: labelServer,
                                    })
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="server in serverOptions"
                                :key="server"
                                :value="server"
                            >
                                {{ server }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Text input if no servers -->
                    <Input
                        v-else
                        id="server-id"
                        :disabled="isLoadingCheck"
                        :model-value="serverId"
                        :placeholder="
                            t('brand.enterField', { field: labelServer })
                        "
                        class="h-9 rounded-lg border-border bg-input px-3 text-xs text-foreground placeholder:text-muted-foreground/60 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                        @update:model-value="
                            emit('update:serverId', String($event))
                        "
                    />
                    <InputError :message="formErrors.server_id" class="mt-1" />
                </div>
            </div>

            <!-- Account Check Status -->
            <div
                v-if="isLoadingCheck || resolvedUsername || checkError"
                role="status"
                aria-live="polite"
                class="mt-4 flex items-center gap-2 rounded-lg border border-border/60 bg-secondary/70 px-3 py-2 text-xs sm:text-sm"
            >
                <Loader2
                    v-if="isLoadingCheck"
                    aria-hidden="true"
                    class="size-4 animate-spin text-primary"
                />
                <div v-if="resolvedUsername" class="font-semibold text-success">
                    Username: {{ resolvedUsername }}
                </div>
                <div
                    v-else-if="checkError"
                    class="font-medium text-destructive"
                >
                    {{ checkError }}
                </div>
                <div v-else-if="isLoadingCheck" class="text-muted-foreground">
                    {{ t('brand.checkingId') }}
                </div>
            </div>

            <!-- Warm Orange Info Notice Banner -->
            <div
                class="mt-4 flex w-full items-center gap-2 rounded-lg border border-primary/40 bg-primary/15 px-3 py-2 text-[11px] text-foreground italic sm:text-xs"
            >
                <Info
                    aria-hidden="true"
                    class="size-3.5 shrink-0 text-primary"
                />
                <span>{{ t('brand.accountNotice') }}</span>
            </div>
        </div>
    </section>
</template>
