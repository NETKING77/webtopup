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
import { CircleAlert, Loader2 } from 'lucide-vue-next';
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
                >1</span
            >
            <h2 class="text-base font-bold tracking-wide text-foreground">
                Masukkan Data Akun
            </h2>
        </div>

        <div class="p-5 sm:p-6">
            <p
                class="mb-5 flex items-center gap-2 rounded-lg border border-border/50 bg-secondary px-3.5 py-2.5 text-xs text-muted-foreground sm:text-sm"
            >
                <CircleAlert
                    aria-hidden="true"
                    class="size-4 shrink-0 text-primary"
                />
                Pastikan data akun yang kamu masukkan benar.
            </p>

            <div
                class="grid gap-4"
                :class="inputType === 'id+server' ? 'sm:grid-cols-2' : ''"
            >
                <!-- ID Input -->
                <div>
                    <Label :for="'account-id'">{{ labelId }}</Label>
                    <Input
                        id="account-id"
                        :model-value="accountId"
                        :placeholder="`Masukkan ${labelId}`"
                        class="mt-1.5 bg-input/70"
                        :disabled="isLoadingCheck"
                        @update:model-value="
                            emit('update:accountId', String($event))
                        "
                    />
                    <InputError :message="formErrors.account_id" class="mt-1" />
                </div>

                <!-- Server Input/Dropdown (conditional) -->
                <div v-if="inputType === 'id+server'">
                    <Label :for="'server-id'">{{ labelServer }}</Label>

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
                            class="mt-1.5 bg-input/70"
                            :disabled="isLoadingCheck"
                        >
                            <SelectValue
                                :placeholder="`Pilih ${labelServer}`"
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
                        :placeholder="`Masukkan ${labelServer}`"
                        class="mt-1.5 bg-input/70"
                        @update:model-value="
                            emit('update:serverId', String($event))
                        "
                    />
                    <InputError :message="formErrors.server_id" class="mt-1" />
                </div>
            </div>

            <div
                v-if="isLoadingCheck || resolvedUsername || checkError"
                role="status"
                aria-live="polite"
                class="mt-4 flex items-center gap-2 rounded-lg border border-border/60 bg-secondary/70 p-3 text-sm"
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
                    Mengecek ID...
                </div>
            </div>
        </div>
    </section>
</template>
