<script setup lang="ts">
import { index } from '@/actions/App/Http/Controllers/Main/HomeController';
import BrandCard from '@/components/BrandCard.vue';
import HeroBanner from '@/components/HeroBanner.vue';
import { useMainLayout } from '@/composables/useMainLayout';
import MainLayout from '@/layouts/MainLayout.vue';
import { PaginationItem } from '@/types';
import { PPOBBrandDataItem, PPOBCategoryDataItem } from '@/types/cms/ppob';
import { SliderDataItem } from '@/types/cms/web';
import { Head, InfiniteScroll, Link, usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent } from 'vue';

defineOptions({
    layout: MainLayout,
});

useMainLayout();

const Maintenance = defineAsyncComponent(
    () => import('@/pages/main/Maintenance.vue'),
);

const props = defineProps<{
    sliders: SliderDataItem[];
    brands: PaginationItem<PPOBBrandDataItem>;
    featured_brands: PPOBBrandDataItem[];
    categories: PPOBCategoryDataItem[];
    search?: string;
}>();

const page = usePage();
const setting = computed(() => page.props.setting);
const activeSearch = computed(() => (props.search ?? '').trim());
</script>

<template>
    <div class="flex flex-1 flex-col">
        <Head>
            <title>{{ setting?.title }}</title>
            <component :is="'script'" type="application/ld+json">
                {{
                    JSON.stringify({
                        '@context': 'https://schema.org',
                        '@type': 'WebSite',
                        name: setting?.title,
                        url: index().url,
                        potentialAction: {
                            '@type': 'SearchAction',
                            target: {
                                '@type': 'EntryPoint',
                                urlTemplate: `${index().url}?search={search_term_string}`,
                            },
                            'query-input': 'required name=search_term_string',
                        },
                    })
                }}
            </component>
        </Head>

        <template v-if="setting?.maintenance_status === 'active'">
            <Maintenance />
        </template>
        <!-- Main Content -->
        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8" v-else>
            <h1 class="sr-only">{{ setting?.title || 'GGStore' }}</h1>

            <!-- Hero Banner -->
            <HeroBanner
                v-if="!activeSearch && sliders.length > 0"
                class="mb-8"
                :slides="sliders"
                :autoplay="true"
                :interval="50000"
            />

            <!-- Categories Section -->
            <section v-if="!activeSearch" class="mb-8">
                <div class="mb-4">
                    <h2 class="text-xl font-bold text-foreground">Kategori</h2>
                </div>
                <div class="flex gap-3 overflow-x-auto pb-2">
                    <Link
                        v-for="category in categories"
                        :href="index().url + '?category=' + category.slug"
                        :key="category.id"
                        prefetch
                        preserve-scroll
                        class="flex min-w-[140px] flex-col items-center gap-2 rounded-lg border border-border/50 bg-card p-4 transition-[transform,border-color,box-shadow] duration-200 hover:scale-105 hover:border-primary/50 hover:shadow-md"
                    >
                        <img
                            v-if="category.image"
                            :src="category.image"
                            :alt="category.name"
                            width="48"
                            height="48"
                            class="h-12 w-12 object-contain"
                            loading="lazy"
                            decoding="async"
                        />
                        <span
                            v-else
                            aria-hidden="true"
                            class="text-3xl"
                        >
                            🎮
                        </span>
                        <span class="text-sm font-semibold text-foreground">
                            {{ category.name }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ category.active_brands_count }} produk
                        </span>
                    </Link>
                </div>
            </section>

            <!-- Featured Brands Section -->
            <section
                class="mb-8"
                v-if="!activeSearch && featured_brands.length > 0"
            >
                <div class="mb-4">
                    <h2 class="text-xl font-bold text-foreground">
                        Produk Unggulan
                    </h2>
                </div>
                <div
                    class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
                >
                    <BrandCard
                        v-for="(brand, idx) in featured_brands"
                        :key="brand.id"
                        :brand="brand"
                        :eager="sliders.length === 0 && idx < 6"
                    />
                </div>
            </section>

            <!-- Brands Section -->
            <section>
                <div
                    class="mb-6 flex flex-wrap items-center justify-between gap-3"
                >
                    <h2 class="text-xl font-bold text-foreground">
                        <template v-if="activeSearch">
                            Hasil pencarian untuk "{{ activeSearch }}"
                        </template>
                        <template v-else>Produk Populer</template>
                    </h2>
                    <Link
                        v-if="activeSearch"
                        :href="index().url"
                        class="text-sm font-medium text-primary hover:underline"
                    >
                        Reset pencarian
                    </Link>
                </div>

                <div
                    v-if="
                        activeSearch &&
                        (!brands?.data || brands.data.length === 0)
                    "
                    class="rounded-lg border border-border/50 bg-card px-6 py-12 text-center"
                >
                    <p class="text-base font-medium text-foreground">
                        Produk tidak ditemukan
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Tidak ada game atau produk yang cocok dengan "{{
                            activeSearch
                        }}".
                    </p>
                    <Link
                        :href="index().url"
                        class="mt-4 inline-flex items-center rounded-md border border-border px-4 py-2 text-sm font-medium text-foreground transition-colors hover:bg-muted"
                    >
                        Lihat semua produk
                    </Link>
                </div>

                <InfiniteScroll v-else data="brands">
                    <div
                        class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
                    >
                        <BrandCard
                            v-for="(brand, idx) in brands?.data"
                            :key="brand.id"
                            :brand="brand"
                            :eager="
                                idx < 6 &&
                                (Boolean(activeSearch) ||
                                    (sliders.length === 0 &&
                                        featured_brands.length === 0))
                            "
                        />
                    </div>
                </InfiniteScroll>
            </section>
        </main>
    </div>
</template>
