<script setup lang="ts">
import ImageUploadPreview from '@/components/ImageUploadPreview.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { type SettingValue } from '@/types/cms/setting';

defineProps<{
    setting?: SettingValue;
    errors: Record<string, string>;
}>();
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-6 md:grid-cols-2">
            <div class="grid gap-2">
                <Label for="title">Judul Website</Label>
                <Input
                    id="title"
                    name="value[title]"
                    :default-value="setting?.title"
                    placeholder="Masukkan judul website"
                />
                <InputError :message="errors['value.title']" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Alamat Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="value[email]"
                    :default-value="setting?.email"
                    placeholder="kontak@contoh.com"
                />
                <InputError :message="errors['value.email']" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Nomor Telepon</Label>
                <Input
                    id="phone"
                    name="value[phone]"
                    :default-value="setting?.phone"
                    placeholder="+62 xxx xxxx xxxx"
                />
                <InputError :message="errors['value.phone']" />
            </div>

            <div class="grid gap-2">
                <Label for="cs">Layanan Pelanggan (CS)</Label>
                <Input
                    id="cs"
                    name="value[cs]"
                    :default-value="setting?.cs"
                    placeholder="Nomor WhatsApp atau kontak"
                />
                <InputError :message="errors['value.cs']" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="footer_description">Deskripsi Footer</Label>
            <Textarea
                id="footer_description"
                name="value[footer_description]"
                :default-value="setting?.footer_description"
                placeholder="Masukkan deskripsi footer"
                rows="3"
            />
            <InputError :message="errors['value.footer_description']" />
        </div>

        <div class="space-y-4 border-t pt-6">
            <div>
                <h3 class="text-sm font-medium text-foreground">
                    Link Media Sosial Footer
                </h3>
                <p class="text-xs text-muted-foreground">
                    Masukkan URL lengkap (diawali https://) untuk ikon media
                    sosial di footer.
                </p>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="social_whatsapp">Link WhatsApp</Label>
                    <Input
                        id="social_whatsapp"
                        type="url"
                        name="value[social_whatsapp]"
                        :default-value="setting?.social_whatsapp ?? ''"
                        placeholder="https://wa.me/6281234567890"
                    />
                    <InputError :message="errors['value.social_whatsapp']" />
                </div>

                <div class="grid gap-2">
                    <Label for="social_instagram">Link Instagram</Label>
                    <Input
                        id="social_instagram"
                        type="url"
                        name="value[social_instagram]"
                        :default-value="setting?.social_instagram ?? ''"
                        placeholder="https://instagram.com/username"
                    />
                    <InputError :message="errors['value.social_instagram']" />
                </div>

                <div class="grid gap-2">
                    <Label for="social_facebook">Link Facebook</Label>
                    <Input
                        id="social_facebook"
                        type="url"
                        name="value[social_facebook]"
                        :default-value="setting?.social_facebook ?? ''"
                        placeholder="https://facebook.com/username"
                    />
                    <InputError :message="errors['value.social_facebook']" />
                </div>

                <div class="grid gap-2">
                    <Label for="social_x">Link X (Twitter)</Label>
                    <Input
                        id="social_x"
                        type="url"
                        name="value[social_x]"
                        :default-value="setting?.social_x ?? ''"
                        placeholder="https://x.com/username"
                    />
                    <InputError :message="errors['value.social_x']" />
                </div>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 sm:gap-6 xl:grid-cols-4">
            <ImageUploadPreview
                input-id="logo"
                input-name="value[logo]"
                label="Logo Website"
                description="Unggah logo website"
                :max-size="10"
                preview-height="100px"
                :initial-preview="setting?.logo || ''"
                :errors="errors['value.logo']"
            />

            <ImageUploadPreview
                input-id="icon"
                input-name="value[icon]"
                label="Ikon Aplikasi"
                description="Unggah ikon aplikasi (persegi)"
                :max-size="10"
                preview-height="100px"
                :initial-preview="setting?.icon || ''"
                :errors="errors['value.icon']"
            />

            <ImageUploadPreview
                input-id="favicon"
                input-name="value[favicon]"
                label="Favicon"
                description="Unggah favicon"
                :max-size="10"
                preview-height="100px"
                :initial-preview="setting?.favicon || ''"
                :errors="errors['value.favicon']"
            />

            <ImageUploadPreview
                input-id="footer_logo"
                input-name="value[footer_logo]"
                label="Logo Footer"
                description="Unggah logo footer"
                :max-size="10"
                preview-height="100px"
                :initial-preview="setting?.footer_logo || ''"
                :errors="errors['value.footer_logo']"
            />
        </div>
    </div>
</template>
