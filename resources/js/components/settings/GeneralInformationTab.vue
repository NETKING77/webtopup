<script setup lang="ts">
import ImageUploadPreview from '@/components/ImageUploadPreview.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency } from '@/lib/utils';
import { type SettingValue } from '@/types/cms/setting';
import { RefreshCw } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface ExchangeRateInfo {
    usd_to_idr: number;
    source: 'auto' | 'manual' | 'fallback';
    mode: 'auto' | 'manual';
    manual_rate: number;
    updated_at: string | null;
}

const props = defineProps<{
    setting?: SettingValue;
    exchangeRateInfo?: ExchangeRateInfo;
    isRefreshingRate?: boolean;
    errors: Record<string, string>;
}>();

const emit = defineEmits<{
    'refresh-rate': [];
}>();

const rateMode = ref<'auto' | 'manual'>(
    props.setting?.currency_rate_mode === 'manual' ? 'manual' : 'auto',
);

watch(
    () => props.setting?.currency_rate_mode,
    (next) => {
        if (next === 'auto' || next === 'manual') {
            rateMode.value = next;
        }
    },
);

const rateSourceLabel = computed(() => {
    const source = props.exchangeRateInfo?.source;
    if (source === 'auto') {
        return 'Otomatis (API)';
    }
    if (source === 'fallback') {
        return 'Fallback Manual (API tidak tersedia)';
    }
    return 'Manual';
});
</script>

<template>
    <div class="space-y-6">
        <div class="grid gap-6 md:grid-cols-2">
            <div class="grid gap-2">
                <Label for="title">Judul Website</Label>
                <Input
                    id="title"
                    name="value[title]"
                    :default-value="setting?.title ?? ''"
                    placeholder="Masukkan judul website"
                />
                <InputError :message="errors['value.title']" />
            </div>

            <div class="grid gap-2">
                <Label for="cms_title">Judul CMS</Label>
                <Input
                    id="cms_title"
                    name="value[cms_title]"
                    :default-value="setting?.cms_title ?? ''"
                    placeholder="Masukkan judul CMS"
                />
                <InputError :message="errors['value.cms_title']" />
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
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-medium text-foreground">
                        Kurs Mata Uang (IDR &harr; USD)
                    </h3>
                    <p class="text-xs text-muted-foreground">
                        Atur konversi estimasi harga USD di storefront. Mode
                        Otomatis mengambil kurs harian dari API publik dan
                        otomatis menggunakan kurs manual sebagai cadangan jika
                        API gagal.
                    </p>
                </div>

                <Button
                    v-if="rateMode === 'auto'"
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="isRefreshingRate"
                    @click="emit('refresh-rate')"
                >
                    <RefreshCw
                        class="mr-2 size-3.5"
                        :class="{ 'animate-spin': isRefreshingRate }"
                    />
                    Perbarui Kurs Sekarang
                </Button>
            </div>

            <div
                v-if="exchangeRateInfo"
                class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-lg border bg-muted/40 px-3.5 py-2.5 text-xs"
            >
                <span class="font-medium text-foreground">
                    Kurs aktif: 1 USD = Rp
                    {{ formatCurrency(exchangeRateInfo.usd_to_idr) }}
                </span>
                <span class="text-muted-foreground">
                    Sumber: {{ rateSourceLabel }}
                </span>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="currency_rate_mode">Mode Kurs USD</Label>
                    <input
                        type="hidden"
                        name="value[currency_rate_mode]"
                        :value="rateMode"
                    />
                    <Select v-model="rateMode">
                        <SelectTrigger id="currency_rate_mode">
                            <SelectValue placeholder="Pilih mode kurs" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="auto">
                                Otomatis (API Publik + Fallback Manual)
                            </SelectItem>
                            <SelectItem value="manual">
                                Manual (Tetap)
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="errors['value.currency_rate_mode']" />
                </div>

                <div class="grid gap-2">
                    <Label for="currency_usd_rate">
                        Kurs Manual / Fallback (1 USD dalam IDR)
                    </Label>
                    <Input
                        id="currency_usd_rate"
                        type="number"
                        step="1"
                        min="1000"
                        max="1000000"
                        name="value[currency_usd_rate]"
                        :default-value="
                            setting?.currency_usd_rate ??
                            exchangeRateInfo?.manual_rate ??
                            16000
                        "
                        placeholder="16000"
                    />
                    <InputError :message="errors['value.currency_usd_rate']" />
                </div>
            </div>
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
