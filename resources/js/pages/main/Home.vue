<script setup lang="ts">
import { index } from '@/actions/App/Http/Controllers/Main/HomeController';
import trendingFlameIcon from '@/assets/icons/trending-flame.svg';
import BrandCard from '@/components/BrandCard.vue';
import HeroBanner from '@/components/HeroBanner.vue';
import { useLocale } from '@/composables/useLocale';
import { useMainLayout } from '@/composables/useMainLayout';
import MainLayout from '@/layouts/MainLayout.vue';
import { PaginationItem } from '@/types';
import { PPOBBrandDataItem, PPOBCategoryDataItem } from '@/types/cms/ppob';
import { SliderDataItem } from '@/types/cms/web';
import { Head, InfiniteScroll, Link, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Loader2 } from 'lucide-vue-next';
import {
    computed,
    defineAsyncComponent,
    onMounted,
    onUnmounted,
    ref,
} from 'vue';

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
const { t } = useLocale();
const setting = computed(() => page.props.setting);
const activeSearch = computed(() => (props.search ?? '').trim());

const activeCategory = computed(() => {
    try {
        return (
            new URL(page.url, 'http://localhost').searchParams.get(
                'category',
            ) ?? ''
        ).trim();
    } catch {
        return '';
    }
});

const categoryScrollRef = ref<HTMLElement | null>(null);
const canScrollLeft = ref(false);
const canScrollRight = ref(false);
let categoryResizeObserver: ResizeObserver | null = null;

const updateCategoryScrollState = () => {
    const el = categoryScrollRef.value;
    if (!el) {
        canScrollLeft.value = false;
        canScrollRight.value = false;
        return;
    }

    canScrollLeft.value = el.scrollLeft > 4;
    canScrollRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
};

const scrollCategories = (direction: 'left' | 'right') => {
    const el = categoryScrollRef.value;
    if (!el) {
        return;
    }

    const delta = Math.max(160, Math.round(el.clientWidth * 0.65));
    el.scrollBy({
        left: direction === 'left' ? -delta : delta,
        behavior: 'smooth',
    });
};

onMounted(() => {
    updateCategoryScrollState();
    if (typeof ResizeObserver !== 'undefined' && categoryScrollRef.value) {
        categoryResizeObserver = new ResizeObserver(updateCategoryScrollState);
        categoryResizeObserver.observe(categoryScrollRef.value);
    }
});

onUnmounted(() => {
    categoryResizeObserver?.disconnect();
    categoryResizeObserver = null;
});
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
        <main v-else class="relative flex flex-1 flex-col bg-background">
            <h1 class="sr-only">{{ setting?.title || 'GGStore' }}</h1>

            <!-- Hero Backdrop Section -->
            <section
                v-if="!activeSearch && sliders.length > 0"
                class="relative flex items-center overflow-hidden border-b border-border/30 bg-secondary/50 py-4 sm:py-6 lg:min-h-[420px] lg:py-8 xl:min-h-[460px]"
            >
                <div
                    aria-hidden="true"
                    class="bg-hero-sparkles pointer-events-none absolute inset-0 opacity-75"
                />
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,hsl(24.58_94.98%_53.14%/0.16),transparent_65%)]"
                />
                <svg
                    aria-hidden="true"
                    viewBox="0 0 1440 160"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    preserveAspectRatio="none"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-20 w-full text-background/70 lg:h-32"
                >
                    <path
                        d="M0 160V118H56V84H98V118H134V62H190V118H236V96H294V44H342V118H402V78H466V118H518V54H574V118H640V88H704V36H768V118H824V72H884V118H938V50H1002V118H1058V86H1126V42H1188V118H1244V76H1308V118H1364V64H1440V160H0Z"
                        fill="currentColor"
                    />
                </svg>

                <div
                    class="relative z-10 mx-auto w-full max-w-7xl px-3 sm:px-4 lg:px-6"
                >
                    <HeroBanner
                        :slides="sliders"
                        :autoplay="true"
                        :interval="50000"
                    />
                </div>
            </section>

            <!-- Storefront Sections -->
            <div
                class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-y-7 px-3 pt-6 pb-6 sm:gap-y-8 sm:px-4 sm:pt-8 lg:px-6 lg:pt-8"
            >
                <!-- Trending Section -->
                <section v-if="!activeSearch && featured_brands.length > 0">
                    <div class="mb-4 text-foreground sm:mb-5">
                        <h2
                            class="flex items-center gap-2 text-base leading-relaxed font-semibold tracking-wider uppercase sm:text-lg"
                        >
                            <img
                                :src="trendingFlameIcon"
                                alt=""
                                aria-hidden="true"
                                width="22"
                                height="22"
                                decoding="async"
                                class="size-5 shrink-0 object-contain sm:size-5.5"
                            />
                            <span>{{ t('home.trending') }}</span>
                        </h2>
                        <p class="pl-7 text-xs text-muted-foreground sm:pl-7.5">
                            {{ t('home.trendingSubtitle') }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3">
                        <BrandCard
                            v-for="(brand, idx) in featured_brands"
                            :key="brand.id"
                            :brand="brand"
                            variant="trending"
                            :eager="sliders.length === 0 && idx < 6"
                        />
                    </div>
                </section>

                <!-- Category Filter Tabs + Catalog Grid -->
                <section>
                    <!-- Search Header -->
                    <div
                        v-if="activeSearch"
                        class="mb-6 flex flex-wrap items-center justify-between gap-3"
                    >
                        <h2
                            class="text-lg font-semibold tracking-wide text-foreground uppercase"
                        >
                            {{
                                t('home.searchResultsFor', {
                                    query: activeSearch,
                                })
                            }}
                        </h2>
                        <Link
                            :href="index().url"
                            class="text-sm font-medium text-primary hover:underline"
                        >
                            {{ t('home.resetSearch') }}
                        </Link>
                    </div>

                    <!-- Horizontal Category Pill Tabs -->
                    <div
                        v-else-if="categories.length > 0"
                        role="tablist"
                        aria-orientation="horizontal"
                        :aria-label="t('home.categoriesAria')"
                        class="mb-6 flex items-center gap-2"
                    >
                        <button
                            v-if="canScrollLeft"
                            type="button"
                            :aria-label="t('home.scrollLeft')"
                            class="bg-button-gradient mb-1 inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90 md:hidden"
                            @click="scrollCategories('left')"
                        >
                            <ChevronLeft aria-hidden="true" class="size-4" />
                        </button>

                        <div
                            ref="categoryScrollRef"
                            class="hide-scrollbar flex flex-1 items-center gap-2.5 overflow-x-auto pb-1 sm:gap-3"
                            @scroll.passive="updateCategoryScrollState"
                        >
                            <Link
                                :href="index().url"
                                prefetch
                                preserve-scroll
                                role="tab"
                                :aria-selected="!activeCategory"
                                class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-medium whitespace-nowrap transition-all sm:px-4 sm:text-sm"
                                :class="
                                    !activeCategory
                                        ? 'bg-button-gradient text-primary-foreground shadow-sm shadow-primary/25'
                                        : 'border border-border/60 bg-muted text-foreground/85 hover:bg-accent hover:text-foreground'
                                "
                            >
                                <span>{{ t('home.all') }}</span>
                            </Link>

                            <Link
                                v-for="category in categories"
                                :key="category.id"
                                :href="`${index().url}?category=${category.slug}`"
                                prefetch
                                preserve-scroll
                                role="tab"
                                :aria-selected="
                                    activeCategory === category.slug
                                "
                                class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-medium whitespace-nowrap transition-all sm:px-4 sm:text-sm"
                                :class="
                                    activeCategory === category.slug
                                        ? 'bg-button-gradient text-primary-foreground shadow-sm shadow-primary/25'
                                        : 'border border-border/60 bg-muted text-foreground/85 hover:bg-accent hover:text-foreground'
                                "
                            >
                                <img
                                    v-if="category.image"
                                    :src="category.image"
                                    :alt="category.name"
                                    width="18"
                                    height="18"
                                    class="size-4.5 shrink-0 rounded-sm object-contain"
                                    loading="lazy"
                                    decoding="async"
                                />
                                <span>{{ category.name }}</span>
                            </Link>
                        </div>

                        <button
                            v-if="canScrollRight"
                            type="button"
                            :aria-label="t('home.scrollRight')"
                            class="bg-button-gradient mb-1 inline-flex size-9 shrink-0 items-center justify-center rounded-lg text-primary-foreground shadow-sm shadow-primary/25 transition-opacity hover:opacity-90 md:hidden"
                            @click="scrollCategories('right')"
                        >
                            <ChevronRight aria-hidden="true" class="size-4" />
                        </button>
                    </div>

                    <!-- Empty Search / Category State -->
                    <div
                        v-if="!brands?.data || brands.data.length === 0"
                        class="rounded-xl border border-border/60 bg-card px-6 py-12 text-center"
                    >
                        <p class="text-base font-semibold text-foreground">
                            {{ t('home.productNotFound') }}
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            <template v-if="activeSearch">
                                {{
                                    t('home.noSearchMatch', {
                                        query: activeSearch,
                                    })
                                }}
                            </template>
                            <template v-else>
                                {{ t('home.noCategoryProducts') }}
                            </template>
                        </p>
                        <Link
                            :href="index().url"
                            class="bg-button-gradient mt-4 inline-flex items-center rounded-lg px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                        >
                            {{ t('home.viewAllProducts') }}
                        </Link>
                    </div>

                    <!-- Product Poster Grid -->
                    <InfiniteScroll v-else data="brands" manual>
                        <div
                            class="my-2 grid grid-cols-3 gap-2.5 sm:grid-cols-4 sm:gap-x-5 sm:gap-y-6 lg:grid-cols-5 xl:grid-cols-6"
                        >
                            <BrandCard
                                v-for="(brand, idx) in brands?.data"
                                :key="brand.id"
                                :brand="brand"
                                variant="poster"
                                :eager="
                                    idx < 6 &&
                                    (Boolean(activeSearch) ||
                                        (sliders.length === 0 &&
                                            featured_brands.length === 0))
                                "
                            />
                        </div>

                        <template #next="{ loading, fetch, hasMore }">
                            <div
                                v-if="hasMore"
                                class="mt-7 flex justify-center"
                            >
                                <button
                                    type="button"
                                    :disabled="loading"
                                    class="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-border/60 bg-secondary px-5 text-sm font-medium text-secondary-foreground shadow-sm transition-colors hover:bg-accent disabled:cursor-not-allowed disabled:opacity-60"
                                    @click="fetch"
                                >
                                    <Loader2
                                        v-if="loading"
                                        aria-hidden="true"
                                        class="size-4 animate-spin"
                                    />
                                    <span>
                                        {{
                                            loading
                                                ? t('home.loading')
                                                : t('home.showMore')
                                        }}
                                    </span>
                                </button>
                            </div>
                        </template>
                    </InfiniteScroll>
                </section>
            </div>
        </main>
    </div>
</template>
