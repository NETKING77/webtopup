<script setup lang="ts">
import {
    index as helpIndex,
    updateInternalNotes,
} from '@/actions/App/Http/Controllers/Cms/HelpController';
import { index as settingIndex } from '@/actions/App/Http/Controllers/Cms/Setting/SettingController';
import Heading from '@/components/Heading.vue';
import Icon from '@/components/Icon.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import { usePageBreadcrumbs } from '@/composables/useBreadcrumbs';
import { useSwal } from '@/composables/useSwal';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BookOpen,
    ChevronDown,
    Clock,
    ExternalLink,
    FileText,
    Headset,
    Mail,
    MessageCircle,
    Pencil,
    Phone,
    Search,
    ShieldCheck,
    User,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface StoreSupport {
    title: string;
    email: string;
    phone: string;
    cs: string;
}

interface InternalSupport {
    pic_name: string;
    pic_role: string;
    pic_phone: string;
    pic_email: string;
    operational_hours: string;
    team_notes: string;
    updated_at: string | null;
    updated_by: string | null;
}

interface HelpGuide {
    id: string;
    category: string;
    title: string;
    summary: string;
    keywords: string[];
    steps: string[];
    superadmin_only: boolean;
}

interface TechnicalTool {
    title: string;
    description: string;
    url: string;
    external: boolean;
    icon: string;
}

const props = defineProps<{
    isSuperadmin: boolean;
    storeSupport: StoreSupport;
    internalSupport: InternalSupport;
    guides: HelpGuide[];
    technicalTools: TechnicalTool[];
}>();

defineOptions({ layout: AppLayout });

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Bantuan',
        href: helpIndex().url,
    },
];

usePageBreadcrumbs(breadcrumbItems);

const { toast } = useSwal();

const searchQuery = ref('');
const selectedCategory = ref('Semua');
const expandedGuideIds = ref<string[]>(
    props.guides.length > 0 ? [props.guides[0].id] : [],
);

const isEditDialogOpen = ref(false);

const form = useForm({
    pic_name: props.internalSupport.pic_name,
    pic_role: props.internalSupport.pic_role,
    pic_phone: props.internalSupport.pic_phone,
    pic_email: props.internalSupport.pic_email,
    operational_hours: props.internalSupport.operational_hours,
    team_notes: props.internalSupport.team_notes,
});

const openEditDialog = () => {
    form.defaults({
        pic_name: props.internalSupport.pic_name,
        pic_role: props.internalSupport.pic_role,
        pic_phone: props.internalSupport.pic_phone,
        pic_email: props.internalSupport.pic_email,
        operational_hours: props.internalSupport.operational_hours,
        team_notes: props.internalSupport.team_notes,
    });
    form.reset();
    form.clearErrors();
    isEditDialogOpen.value = true;
};

const submitInternalNotes = () => {
    form.put(updateInternalNotes().url, {
        preserveScroll: true,
        onSuccess: () => {
            isEditDialogOpen.value = false;
            toast.fire({
                icon: 'success',
                title: 'Kontak & catatan tim berhasil disimpan.',
            });
        },
    });
};

const hasInternalContact = computed(() =>
    Boolean(
        props.internalSupport.pic_name ||
        props.internalSupport.pic_role ||
        props.internalSupport.pic_phone ||
        props.internalSupport.pic_email ||
        props.internalSupport.operational_hours,
    ),
);

const buildWhatsAppHref = (phone: string): string | null => {
    const digits = phone.replace(/\D/g, '');
    if (digits.length < 8) {
        return null;
    }

    const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;

    return `https://wa.me/${normalized}`;
};

const safeExternalUrl = (url: string): string | null => {
    const trimmed = url.trim();
    if (!trimmed) {
        return null;
    }

    return /^https?:\/\//i.test(trimmed) ? trimmed : null;
};

const picWhatsAppHref = computed(() =>
    buildWhatsAppHref(props.internalSupport.pic_phone),
);

const storeCsHref = computed(() => safeExternalUrl(props.storeSupport.cs));

const formattedUpdatedAt = computed(() => {
    if (!props.internalSupport.updated_at) {
        return null;
    }

    const parsed = new Date(props.internalSupport.updated_at);
    if (Number.isNaN(parsed.getTime())) {
        return null;
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(parsed);
});

const categories = computed(() => [
    'Semua',
    ...Array.from(new Set(props.guides.map((guide) => guide.category))),
]);

const filteredGuides = computed(() => {
    const keyword = searchQuery.value.trim().toLowerCase();

    return props.guides.filter((guide) => {
        const matchesCategory =
            selectedCategory.value === 'Semua' ||
            guide.category === selectedCategory.value;

        if (!matchesCategory) {
            return false;
        }

        if (!keyword) {
            return true;
        }

        const searchable = [
            guide.title,
            guide.summary,
            guide.category,
            ...guide.keywords,
            ...guide.steps,
        ]
            .join(' ')
            .toLowerCase();

        return searchable.includes(keyword);
    });
});

const isGuideExpanded = (guideId: string): boolean => {
    if (searchQuery.value.trim().length > 0) {
        return true;
    }

    return expandedGuideIds.value.includes(guideId);
};

const toggleGuide = (guideId: string) => {
    if (expandedGuideIds.value.includes(guideId)) {
        expandedGuideIds.value = expandedGuideIds.value.filter(
            (id) => id !== guideId,
        );
    } else {
        expandedGuideIds.value = [...expandedGuideIds.value, guideId];
    }
};

const resetFilters = () => {
    searchQuery.value = '';
    selectedCategory.value = 'Semua';
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-5 rounded-xl sm:gap-6">
        <Head title="Pusat Bantuan" />

        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <Heading
                class="mb-0"
                title="Pusat Bantuan & Panduan Tim"
                description="Kontak support, catatan SOP tim internal, dan panduan operasional CMS."
            />

            <Button
                v-if="isSuperadmin"
                type="button"
                variant="outline"
                class="w-full shrink-0 sm:w-auto"
                @click="openEditDialog"
            >
                <Pencil class="size-4" />
                Edit Kontak &amp; Catatan
            </Button>
        </div>

        <!-- Kontak Support & Catatan Tim Internal -->
        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Headset class="size-4 text-primary" />
                        Kontak Support &amp; PIC Internal
                    </CardTitle>
                    <CardDescription>
                        Kontak penanggung jawab teknis tim dan kontak layanan
                        toko dari Pengaturan CMS.
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-5">
                    <!-- PIC / Teknis Internal -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                PIC / Teknis Internal
                            </p>
                            <Badge
                                v-if="internalSupport.pic_role"
                                variant="secondary"
                            >
                                {{ internalSupport.pic_role }}
                            </Badge>
                        </div>

                        <div
                            v-if="hasInternalContact"
                            class="space-y-2.5 rounded-lg border bg-muted/30 p-3.5 text-sm"
                        >
                            <div
                                v-if="internalSupport.pic_name"
                                class="flex items-center gap-2.5 font-medium text-foreground"
                            >
                                <User
                                    class="size-4 shrink-0 text-muted-foreground"
                                />
                                <span>{{ internalSupport.pic_name }}</span>
                            </div>

                            <div
                                v-if="internalSupport.pic_phone"
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div
                                    class="flex items-center gap-2.5 text-muted-foreground"
                                >
                                    <Phone class="size-4 shrink-0" />
                                    <span class="text-foreground">{{
                                        internalSupport.pic_phone
                                    }}</span>
                                </div>
                                <Button
                                    v-if="picWhatsAppHref"
                                    as="a"
                                    :href="picWhatsAppHref"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    variant="outline"
                                    size="sm"
                                >
                                    <MessageCircle class="size-3.5" />
                                    WhatsApp
                                </Button>
                            </div>

                            <div
                                v-if="internalSupport.pic_email"
                                class="flex items-center gap-2.5 text-muted-foreground"
                            >
                                <Mail class="size-4 shrink-0" />
                                <a
                                    :href="`mailto:${internalSupport.pic_email}`"
                                    class="text-foreground underline-offset-4 hover:underline"
                                >
                                    {{ internalSupport.pic_email }}
                                </a>
                            </div>

                            <div
                                v-if="internalSupport.operational_hours"
                                class="flex items-center gap-2.5 text-muted-foreground"
                            >
                                <Clock class="size-4 shrink-0" />
                                <span>{{
                                    internalSupport.operational_hours
                                }}</span>
                            </div>
                        </div>

                        <div
                            v-else
                            class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                        >
                            Belum ada kontak PIC / teknis internal yang
                            disimpan.
                            <span v-if="isSuperadmin">
                                Klik <strong>Edit Kontak &amp; Catatan</strong>
                                untuk mengisinya.
                            </span>
                            <span v-else>
                                Hubungi Superadmin untuk melengkapi kontak tim
                                internal.
                            </span>
                        </div>
                    </div>

                    <Separator />

                    <!-- Kontak Layanan Toko dari CMS Settings -->
                    <div class="space-y-3">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <p
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Kontak Layanan Toko
                                <span v-if="storeSupport.title">
                                    ({{ storeSupport.title }})
                                </span>
                            </p>
                            <Link
                                v-if="isSuperadmin"
                                :href="settingIndex().url"
                                class="shrink-0 text-xs font-medium text-primary underline-offset-4 hover:underline"
                            >
                                Ubah di Pengaturan
                            </Link>
                        </div>

                        <div class="space-y-2 text-sm">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <span class="text-muted-foreground"
                                    >Telepon</span
                                >
                                <span
                                    class="font-medium break-all text-foreground"
                                >
                                    {{ storeSupport.phone || 'Belum diatur' }}
                                </span>
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <span class="text-muted-foreground">Email</span>
                                <a
                                    v-if="storeSupport.email"
                                    :href="`mailto:${storeSupport.email}`"
                                    class="min-w-0 font-medium break-all text-foreground underline-offset-4 hover:underline"
                                >
                                    {{ storeSupport.email }}
                                </a>
                                <span v-else class="text-muted-foreground">
                                    Belum diatur
                                </span>
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 pt-1"
                            >
                                <span class="text-muted-foreground"
                                    >Link CS Publik</span
                                >
                                <Button
                                    v-if="storeCsHref"
                                    as="a"
                                    :href="storeCsHref"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    variant="secondary"
                                    size="sm"
                                >
                                    Buka CS
                                    <ExternalLink class="size-3.5" />
                                </Button>
                                <span v-else class="text-muted-foreground">
                                    Belum diatur
                                </span>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Catatan SOP Tim Internal -->
            <Card class="flex flex-col">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <FileText class="size-4 text-primary" />
                        Catatan SOP Tim Internal
                    </CardTitle>
                    <CardDescription>
                        Aturan operasional, jadwal shift, atau catatan eskalasi
                        khusus tim internal.
                    </CardDescription>
                </CardHeader>

                <CardContent class="flex flex-1 flex-col justify-between gap-4">
                    <div
                        v-if="internalSupport.team_notes"
                        class="flex-1 rounded-lg border bg-muted/30 p-4 text-sm leading-relaxed whitespace-pre-line text-foreground"
                    >
                        {{ internalSupport.team_notes }}
                    </div>

                    <div
                        v-else
                        class="flex flex-1 items-center justify-center rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
                    >
                        <p>
                            Belum ada catatan SOP internal tim.
                            <span v-if="isSuperadmin" class="mt-1 block">
                                Tambahkan catatan penting untuk admin melalui
                                tombol
                                <strong>Edit Kontak &amp; Catatan</strong>.
                            </span>
                        </p>
                    </div>

                    <p
                        v-if="formattedUpdatedAt || internalSupport.updated_by"
                        class="text-xs text-muted-foreground"
                    >
                        Terakhir diperbarui
                        <span v-if="internalSupport.updated_by">
                            oleh {{ internalSupport.updated_by }}
                        </span>
                        <span v-if="formattedUpdatedAt">
                            pada {{ formattedUpdatedAt }}
                        </span>
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Panduan Operasional CMS (Terstruktur + Pencarian) -->
        <Card>
            <CardHeader class="space-y-4">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="space-y-1">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <BookOpen class="size-4 text-primary" />
                            Panduan Operasional CMS
                        </CardTitle>
                        <CardDescription>
                            Panduan terstruktur sesuai modul dan hak akses akun
                            Anda.
                        </CardDescription>
                    </div>

                    <p class="text-xs text-muted-foreground">
                        Menampilkan {{ filteredGuides.length }} dari
                        {{ guides.length }} panduan
                    </p>
                </div>

                <div class="flex flex-col gap-3 md:flex-row md:items-center">
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari panduan (mis. validasi bayar, gift order, live chat, eskalasi)..."
                            class="pr-9 pl-9"
                            aria-label="Cari panduan operasional"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            class="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
                            aria-label="Hapus pencarian"
                            @click="searchQuery = ''"
                        >
                            <X class="size-4" />
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <Button
                            v-for="category in categories"
                            :key="category"
                            type="button"
                            size="sm"
                            :variant="
                                selectedCategory === category
                                    ? 'default'
                                    : 'outline'
                            "
                            @click="selectedCategory = category"
                        >
                            {{ category }}
                        </Button>
                    </div>
                </div>
            </CardHeader>

            <CardContent>
                <div v-if="filteredGuides.length > 0" class="space-y-3">
                    <div
                        v-for="guide in filteredGuides"
                        :key="guide.id"
                        class="rounded-lg border bg-card transition-colors"
                    >
                        <button
                            type="button"
                            class="flex w-full items-start justify-between gap-4 p-4 text-left hover:bg-muted/40"
                            :aria-expanded="isGuideExpanded(guide.id)"
                            @click="toggleGuide(guide.id)"
                        >
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Badge variant="secondary">
                                        {{ guide.category }}
                                    </Badge>
                                    <Badge
                                        v-if="guide.superadmin_only"
                                        variant="outline"
                                    >
                                        <ShieldCheck class="size-3" />
                                        Superadmin
                                    </Badge>
                                </div>
                                <h3
                                    class="text-sm font-semibold text-foreground"
                                >
                                    {{ guide.title }}
                                </h3>
                                <p class="text-xs text-muted-foreground">
                                    {{ guide.summary }}
                                </p>
                            </div>

                            <ChevronDown
                                class="mt-1 size-4 shrink-0 text-muted-foreground transition-transform duration-200"
                                :class="{
                                    'rotate-180': isGuideExpanded(guide.id),
                                }"
                            />
                        </button>

                        <div
                            v-if="isGuideExpanded(guide.id)"
                            class="border-t bg-muted/20 px-4 py-3.5"
                        >
                            <ol class="space-y-2 text-sm text-foreground">
                                <li
                                    v-for="(step, idx) in guide.steps"
                                    :key="idx"
                                    class="flex items-start gap-2.5"
                                >
                                    <span
                                        class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <span class="leading-relaxed">{{
                                        step
                                    }}</span>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="flex flex-col items-center justify-center gap-3 rounded-lg border border-dashed py-10 text-center"
                >
                    <p class="text-sm font-medium text-foreground">
                        Panduan tidak ditemukan
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Coba gunakan kata kunci lain atau ubah filter kategori.
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="resetFilters"
                    >
                        Reset Pencarian
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Akses Teknis (Khusus Superadmin) -->
        <Card v-if="isSuperadmin && technicalTools.length > 0">
            <CardHeader>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <ShieldCheck class="size-4 text-primary" />
                        Akses Teknis &amp; Sistem
                    </CardTitle>
                    <Badge variant="outline">Khusus Superadmin</Badge>
                </div>
                <CardDescription>
                    Pintasan teknis yang hanya tersedia untuk peran Superadmin.
                </CardDescription>
            </CardHeader>

            <CardContent>
                <div class="grid gap-4 md:grid-cols-2">
                    <template v-for="tool in technicalTools" :key="tool.title">
                        <a
                            v-if="tool.external"
                            :href="tool.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group flex items-start justify-between gap-3 rounded-lg border p-4 transition-colors hover:bg-muted/40"
                        >
                            <div class="flex items-start gap-3">
                                <div
                                    class="rounded-md bg-muted p-2 text-foreground"
                                >
                                    <Icon :name="tool.icon" class="size-4" />
                                </div>
                                <div class="space-y-1">
                                    <p
                                        class="text-sm font-semibold text-foreground group-hover:text-primary"
                                    >
                                        {{ tool.title }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ tool.description }}
                                    </p>
                                </div>
                            </div>
                            <ExternalLink
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                        </a>

                        <Link
                            v-else
                            :href="tool.url"
                            prefetch
                            class="group flex items-start justify-between gap-3 rounded-lg border p-4 transition-colors hover:bg-muted/40"
                        >
                            <div class="flex items-start gap-3">
                                <div
                                    class="rounded-md bg-muted p-2 text-foreground"
                                >
                                    <Icon :name="tool.icon" class="size-4" />
                                </div>
                                <div class="space-y-1">
                                    <p
                                        class="text-sm font-semibold text-foreground group-hover:text-primary"
                                    >
                                        {{ tool.title }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ tool.description }}
                                    </p>
                                </div>
                            </div>
                        </Link>
                    </template>
                </div>
            </CardContent>
        </Card>

        <!-- Dialog Edit Kontak PIC & Catatan Tim (Superadmin Only) -->
        <Dialog v-if="isSuperadmin" v-model:open="isEditDialogOpen">
            <DialogContent class="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Edit Kontak PIC &amp; Catatan Tim</DialogTitle>
                    <DialogDescription>
                        Informasi ini hanya tampil di halaman Bantuan CMS untuk
                        tim internal (tidak tampil di halaman publik toko).
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitInternalNotes">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="pic_name"
                                >Nama PIC / Penanggung Jawab</Label
                            >
                            <Input
                                id="pic_name"
                                v-model="form.pic_name"
                                type="text"
                                placeholder="Nama pemilik atau PIC teknis"
                            />
                            <InputError :message="form.errors.pic_name" />
                        </div>

                        <div class="space-y-2">
                            <Label for="pic_role">Peran / Jabatan</Label>
                            <Input
                                id="pic_role"
                                v-model="form.pic_role"
                                type="text"
                                placeholder="Mis. Owner / Tim Teknis"
                            />
                            <InputError :message="form.errors.pic_role" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="pic_phone"
                                >Nomor WhatsApp / Telepon</Label
                            >
                            <Input
                                id="pic_phone"
                                v-model="form.pic_phone"
                                type="text"
                                placeholder="Mis. 081234567890"
                            />
                            <InputError :message="form.errors.pic_phone" />
                        </div>

                        <div class="space-y-2">
                            <Label for="pic_email">Email PIC</Label>
                            <Input
                                id="pic_email"
                                v-model="form.pic_email"
                                type="email"
                                placeholder="Mis. teknis@domain.com"
                            />
                            <InputError :message="form.errors.pic_email" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="operational_hours"
                            >Jam Operasional / Respon</Label
                        >
                        <Input
                            id="operational_hours"
                            v-model="form.operational_hours"
                            type="text"
                            placeholder="Mis. Senin–Minggu, 09.00–22.00 WIB"
                        />
                        <InputError :message="form.errors.operational_hours" />
                    </div>

                    <div class="space-y-2">
                        <Label for="team_notes">Catatan SOP Tim Internal</Label>
                        <Textarea
                            id="team_notes"
                            v-model="form.team_notes"
                            rows="6"
                            placeholder="Tuliskan SOP internal, prosedur eskalasi, atau catatan penting untuk admin..."
                        />
                        <InputError :message="form.errors.team_notes" />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="form.processing"
                            @click="isEditDialogOpen = false"
                        >
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Perubahan'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
