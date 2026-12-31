<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Cms/Web/FaqController';
import InputDescription from '@/components/InputDescription.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import QuilTextEditor from '@/components/ui/quil-editor/QuilTextEditor.vue';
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
import { ref } from 'vue';

const { toast } = useSwal();

// Question & Answer state
const question = ref<string>('');
const answer = ref<string>('');
</script>

<template>
    <Modal v-slot="{ close }">
        <div class="p-6">
            <h2 class="text-lg font-medium">Tambah FAQ</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Buat FAQ baru dengan mengisi formulir di bawah ini.
            </p>

            <Form
                v-bind="store.form()"
                class="mt-6 space-y-6"
                @success="
                    () => {
                        toast.fire({
                            icon: 'success',
                            title: 'FAQ berhasil dibuat.',
                        });
                        close();
                    }
                "
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="question">Pertanyaan</Label>
                    <InputDescription>
                        Pertanyaan FAQ.
                    </InputDescription>
                    <Input
                        id="question"
                        name="question"
                        type="hidden"
                        :value="question"
                    />
                    <QuilTextEditor
                        @update:content="
                            (value) => {
                                question = value;
                            }
                        "
                    />
                    <InputError :message="errors.question" />
                </div>

                <div class="grid gap-2">
                    <Label for="answer">Jawaban</Label>
                    <InputDescription>
                        Jawaban FAQ.
                    </InputDescription>
                    <Input
                        id="answer"
                        name="answer"
                        type="hidden"
                        :value="answer"
                    />
                    <QuilTextEditor
                        @update:content="
                            (value) => {
                                answer = value;
                            }
                        "
                    />
                    <InputError :message="errors.answer" />
                </div>

                <div class="grid gap-2">
                    <Label for="order">Urutan</Label>
                    <InputDescription>
                        Urutan tampilan FAQ.
                    </InputDescription>
                    <Input
                        id="order"
                        name="order"
                        type="number"
                        class="mt-1 block w-full"
                        required
                        autofocus
                    />
                    <InputError :message="errors.order" />
                </div>

                <div class="grid gap-2">
                    <Label for="status">Status</Label>
                    <InputDescription>
                        Pilih status FAQ.
                    </InputDescription>
                    <Select name="status" default-value="1">
                        <SelectTrigger id="status" class="mt-1 w-full">
                            <SelectValue placeholder="Pilih status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="1">Aktif</SelectItem>
                            <SelectItem value="0">Tidak Aktif</SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors.status" />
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
