<script setup lang="ts">
import {
    search as searchBrands,
    show as showBrand,
} from '@/actions/App/Http/Controllers/Main/BrandController';
import { index as homeIndex } from '@/actions/App/Http/Controllers/Main/HomeController';
import LanguageCurrencyModal from '@/components/LanguageCurrencyModal.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useAppearance } from '@/composables/useAppearance';
import { useInitials } from '@/composables/useInitials';
import { useLocale } from '@/composables/useLocale';
import { useSwal } from '@/composables/useSwal';
import { home, login, logout as logoutRoute } from '@/routes';
import { dashboard as cmsDashboard } from '@/routes/cms';
import { index as profileIndex } from '@/routes/main/profile';
import { check as transactionCheck } from '@/routes/transaction';
import { Link, router, usePage } from '@inertiajs/vue3';
import { onClickOutside, useDebounceFn } from '@vueuse/core';
import axios from 'axios';
import {
    LayoutGrid,
    Loader2,
    LogIn,
    LogOut,
    Menu,
    Monitor,
    Moon,
    Receipt,
    Search,
    ShoppingBag,
    Sun,
    User,
    UserPlus,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

interface Props {
    showSearch?: boolean;
}

interface BrandSearchItem {
    id: number;
    name: string;
    slug: string;
    image?: string;
    category?: {
        name: string;
        slug: string;
    } | null;
}

const page = usePage();
const mobileMenuOpen = ref(false);
const { confirm } = useSwal();
const { appearance, updateAppearance } = useAppearance();
const { getInitials } = useInitials();
const { t } = useLocale();

const authUser = computed(() => page.props.auth?.user ?? null);
const userAvatar = computed(() => {
    const avatar = authUser.value?.avatar?.trim();

    return avatar ? avatar : null;
});
const avatarLoadFailed = ref(false);
const userInitials = computed(() => getInitials(authUser.value?.name) || 'U');

watch(userAvatar, () => {
    avatarLoadFailed.value = false;
});

const isAdmin = computed(() => {
    const roles = authUser.value?.roles ?? [];

    return roles.includes('superadmin') || roles.includes('admin');
});

const homePath = home().url;
const brandPrefix = `${homePath}/brand/`;
const transactionPath = transactionCheck().url;

const currentPath = computed(() => {
    try {
        return new URL(page.url, 'http://localhost').pathname;
    } catch {
        return homePath;
    }
});

const isHomeActive = computed(
    () =>
        currentPath.value === homePath ||
        currentPath.value === `${homePath}/` ||
        currentPath.value.startsWith(brandPrefix),
);

const isTransactionActive = computed(
    () =>
        currentPath.value === transactionPath ||
        currentPath.value.startsWith(`${transactionPath}/`),
);

// Reactive store branding so persistent layout updates automatically
const appName = computed(() => page.props.setting?.title || 'GameStore');
const appLogo = computed(() => page.props.setting?.logo);

withDefaults(defineProps<Props>(), {
    showSearch: true,
});

const searchContainerRef = ref<HTMLElement | null>(null);
const mobileSearchTriggerRef = ref<HTMLElement | null>(null);
const mobileSearchOpen = ref(false);
const searchQuery = ref('');
const searchResults = ref<BrandSearchItem[]>([]);
const isSearching = ref(false);
const isDropdownOpen = ref(false);
const hasSearched = ref(false);
const searchError = ref(false);
const activeIndex = ref(-1);

let searchAbortController: AbortController | null = null;
let latestRequestId = 0;
let isUnmounted = false;

const trimmedQuery = computed(() => searchQuery.value.trim());

const readSearchParamFromUrl = (url: string): string => {
    try {
        const parsed = new URL(url, 'http://localhost');
        return parsed.pathname === homePath ||
            parsed.pathname === `${homePath}/`
            ? (parsed.searchParams.get('search') ?? '').trim()
            : '';
    } catch {
        return '';
    }
};

watch(
    () => page.url,
    (url) => {
        const urlSearch = readSearchParamFromUrl(url);
        if (urlSearch !== searchQuery.value) {
            searchQuery.value = urlSearch;
        }
        isDropdownOpen.value = false;
        mobileSearchOpen.value = false;
        mobileMenuOpen.value = false;
        activeIndex.value = -1;
    },
    { immediate: true },
);

const fetchBrandResults = useDebounceFn(async (term: string) => {
    const trimmed = term.trim();
    if (isUnmounted || !trimmed) {
        return;
    }

    searchAbortController?.abort();
    searchAbortController = new AbortController();
    const requestId = ++latestRequestId;

    isSearching.value = true;
    searchError.value = false;

    try {
        const response = await axios.get<{ data: BrandSearchItem[] }>(
            searchBrands.url({ query: { q: trimmed } }),
            { signal: searchAbortController.signal },
        );

        if (isUnmounted || requestId !== latestRequestId) {
            return;
        }

        searchResults.value = response.data?.data ?? [];
        hasSearched.value = true;
        activeIndex.value = -1;
    } catch (error) {
        if (
            isUnmounted ||
            axios.isCancel(error) ||
            requestId !== latestRequestId
        ) {
            return;
        }

        searchResults.value = [];
        hasSearched.value = true;
        searchError.value = true;
    } finally {
        if (!isUnmounted && requestId === latestRequestId) {
            isSearching.value = false;
        }
    }
}, 250);

const handleSearchInput = (value: string | number) => {
    const next = String(value);
    searchQuery.value = next;
    activeIndex.value = -1;

    const trimmed = next.trim();
    if (!trimmed) {
        searchAbortController?.abort();
        latestRequestId++;
        searchResults.value = [];
        isSearching.value = false;
        hasSearched.value = false;
        searchError.value = false;
        isDropdownOpen.value = false;
        return;
    }

    isDropdownOpen.value = true;
    hasSearched.value = false;
    searchError.value = false;
    fetchBrandResults(trimmed);
};

const handleSearchFocus = () => {
    if (!trimmedQuery.value) {
        return;
    }

    isDropdownOpen.value = true;
    if (!hasSearched.value && !isSearching.value) {
        fetchBrandResults(trimmedQuery.value);
    }
};

const closeDropdown = () => {
    isDropdownOpen.value = false;
    activeIndex.value = -1;
};

const closeMobileSearch = () => {
    mobileSearchOpen.value = false;
    closeDropdown();
};

const toggleMobileSearch = async () => {
    if (mobileSearchOpen.value) {
        closeMobileSearch();
        return;
    }

    mobileMenuOpen.value = false;
    mobileSearchOpen.value = true;
    await nextTick();
    searchContainerRef.value?.querySelector('input')?.focus();
};

const handleBrandSelect = () => {
    closeMobileSearch();
};

const clearSearch = () => {
    searchAbortController?.abort();
    latestRequestId++;
    searchQuery.value = '';
    searchResults.value = [];
    isSearching.value = false;
    hasSearched.value = false;
    searchError.value = false;
    closeDropdown();

    if (readSearchParamFromUrl(page.url) !== '') {
        router.get(homeIndex.url(), {}, { replace: true });
    }
};

const submitSearch = () => {
    if (
        isDropdownOpen.value &&
        activeIndex.value >= 0 &&
        activeIndex.value < searchResults.value.length
    ) {
        const selected = searchResults.value[activeIndex.value];
        closeMobileSearch();
        router.visit(showBrand.url({ brand: selected.slug }));
        return;
    }

    const trimmed = trimmedQuery.value;
    searchAbortController?.abort();
    closeMobileSearch();

    router.get(
        homeIndex.url({
            query: trimmed ? { search: trimmed } : undefined,
        }),
    );
};

const handleSearchKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        if (isDropdownOpen.value) {
            closeDropdown();
        } else if (mobileSearchOpen.value) {
            mobileSearchOpen.value = false;
        }
        return;
    }

    if (!isDropdownOpen.value || searchResults.value.length === 0) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeIndex.value =
            (activeIndex.value + 1) % searchResults.value.length;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value =
            activeIndex.value <= 0
                ? searchResults.value.length - 1
                : activeIndex.value - 1;
    }
};

onClickOutside(
    searchContainerRef,
    () => {
        closeDropdown();
        if (!trimmedQuery.value) {
            mobileSearchOpen.value = false;
        }
    },
    { ignore: [mobileSearchTriggerRef] },
);

onBeforeUnmount(() => {
    isUnmounted = true;
    latestRequestId++;
    searchAbortController?.abort();
    searchAbortController = null;
});

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
};

watch(mobileMenuOpen, (open) => {
    if (open) {
        closeMobileSearch();
    }
});

const logout = () => {
    closeMobileMenu();
    confirm({
        title: t('header.logoutConfirmTitle'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: t('header.logoutConfirmYes'),
        cancelButtonText: t('header.logoutConfirmCancel'),
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(logoutRoute.url());
        }
    });
};
</script>

<template>
    <header
        class="sticky top-0 z-40 w-full flex-none bg-secondary/85 backdrop-blur-md transition-colors duration-300 print:hidden"
    >
        <!-- Top Row: Logo + Full-width Search + Mobile Controls -->
        <div class="border-b border-border/40">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-2 gap-y-2.5 px-3 py-2.5 sm:gap-x-4 sm:px-4 sm:py-3 md:h-16 md:flex-nowrap md:py-0 lg:px-6"
            >
                <!-- Logo -->
                <Link
                    :href="home().url"
                    prefetch
                    class="order-1 flex min-w-0 shrink-0 items-center gap-2 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none sm:gap-2.5"
                >
                    <img
                        v-if="appLogo"
                        :src="appLogo"
                        :alt="appName"
                        width="120"
                        height="40"
                        decoding="async"
                        class="h-8 w-auto max-w-[135px] object-contain sm:h-9 sm:max-w-[170px] lg:h-10 lg:max-w-[180px]"
                    />
                    <div
                        v-else
                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm sm:h-9 sm:w-9 lg:h-10 lg:w-10"
                    >
                        <span class="text-base font-bold sm:text-lg">{{
                            appName.charAt(0)
                        }}</span>
                    </div>
                    <span
                        class="hidden truncate text-lg font-bold tracking-wide text-foreground sm:inline"
                    >
                        {{ appName }}
                    </span>
                </Link>

                <!-- Search Bar -->
                <div
                    v-if="showSearch"
                    ref="searchContainerRef"
                    :class="[
                        'relative order-3 w-full basis-full md:order-2 md:block md:flex-1 md:basis-auto',
                        mobileSearchOpen ? 'block pb-1 md:pb-0' : 'hidden',
                    ]"
                >
                    <form
                        id="navbar-search-form"
                        role="search"
                        class="relative w-full"
                        @submit.prevent="submitSearch"
                    >
                        <Search
                            aria-hidden="true"
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            :model-value="searchQuery"
                            type="text"
                            role="combobox"
                            :aria-label="t('header.searchAriaLabel')"
                            :aria-expanded="
                                isDropdownOpen && trimmedQuery.length > 0
                            "
                            aria-controls="navbar-search-results"
                            aria-autocomplete="list"
                            :aria-activedescendant="
                                activeIndex >= 0
                                    ? `navbar-search-option-${activeIndex}`
                                    : undefined
                            "
                            autocomplete="off"
                            :placeholder="t('header.searchPlaceholder')"
                            class="h-9 w-full rounded-lg border-border/60 bg-input/80 pr-9 pl-9 text-sm text-foreground placeholder:text-muted-foreground/80 focus-visible:border-primary focus-visible:ring-1 focus-visible:ring-primary"
                            @update:model-value="handleSearchInput"
                            @focus="handleSearchFocus"
                            @keydown="handleSearchKeydown"
                        />
                        <Loader2
                            v-if="isSearching"
                            aria-hidden="true"
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 animate-spin text-muted-foreground"
                        />
                        <button
                            v-else-if="searchQuery.length > 0"
                            type="button"
                            :aria-label="t('header.clearSearch')"
                            class="absolute top-1/2 right-2 flex size-6 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                            @click="clearSearch"
                        >
                            <X class="size-3.5" />
                        </button>
                    </form>

                    <!-- Live Search Results Dropdown -->
                    <div
                        v-if="isDropdownOpen && trimmedQuery.length > 0"
                        id="navbar-search-results"
                        class="absolute top-full right-0 left-0 z-50 mt-2 overflow-hidden rounded-xl border border-border bg-popover text-popover-foreground shadow-xl"
                    >
                        <div
                            v-if="isSearching && searchResults.length === 0"
                            role="status"
                            aria-live="polite"
                            class="flex items-center gap-2 px-4 py-3 text-sm text-muted-foreground"
                        >
                            <Loader2
                                aria-hidden="true"
                                class="size-4 animate-spin"
                            />
                            <span>{{ t('header.searching') }}</span>
                        </div>

                        <template v-else-if="searchResults.length > 0">
                            <ul
                                role="listbox"
                                class="max-h-80 divide-y divide-border/50 overflow-y-auto"
                            >
                                <li
                                    v-for="(brand, index) in searchResults"
                                    :id="`navbar-search-option-${index}`"
                                    :key="brand.id"
                                    role="option"
                                    :aria-selected="activeIndex === index"
                                >
                                    <Link
                                        :href="
                                            showBrand.url({
                                                brand: brand.slug,
                                            })
                                        "
                                        class="flex items-center gap-3 px-3 py-2.5 transition-colors hover:bg-accent"
                                        :class="{
                                            'bg-accent': activeIndex === index,
                                        }"
                                        @mouseenter="activeIndex = index"
                                        @click="handleBrandSelect"
                                    >
                                        <img
                                            v-if="brand.image"
                                            :src="brand.image"
                                            :alt="brand.name"
                                            class="size-10 shrink-0 rounded-lg bg-muted object-cover"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                        <div
                                            v-else
                                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                                        >
                                            <ShoppingBag
                                                class="size-4 opacity-50"
                                            />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p
                                                class="truncate text-sm font-medium text-foreground"
                                            >
                                                {{ brand.name }}
                                            </p>
                                            <p
                                                v-if="brand.category?.name"
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                {{ brand.category.name }}
                                            </p>
                                        </div>
                                    </Link>
                                </li>
                            </ul>
                            <button
                                type="button"
                                class="flex w-full items-center justify-center gap-1.5 border-t border-border/60 bg-secondary/70 px-4 py-2.5 text-xs font-semibold text-primary transition-colors hover:bg-accent"
                                @click="submitSearch"
                            >
                                <Search class="size-3.5" />
                                <span class="truncate">
                                    {{
                                        t('header.viewAllResults', {
                                            query: trimmedQuery,
                                        })
                                    }}
                                </span>
                            </button>
                        </template>

                        <div
                            v-else-if="searchError"
                            role="status"
                            aria-live="polite"
                            class="px-4 py-3 text-sm text-muted-foreground"
                        >
                            {{ t('header.searchError') }}
                        </div>

                        <div
                            v-else-if="hasSearched"
                            role="status"
                            aria-live="polite"
                            class="px-4 py-4 text-center text-sm text-muted-foreground"
                        >
                            {{ t('header.searchEmpty') }}
                        </div>
                    </div>
                </div>

                <!-- Spacer when search is hidden -->
                <div v-else class="hidden flex-1 md:order-2 md:block"></div>

                <!-- Desktop Language & Currency Switcher -->
                <div class="hidden shrink-0 items-center md:order-3 md:flex">
                    <LanguageCurrencyModal />
                </div>

                <!-- Mobile Action Buttons -->
                <div
                    class="order-2 flex shrink-0 items-center gap-1.5 sm:gap-2 md:order-4 md:hidden"
                >
                    <!-- Mobile Language & Currency Trigger -->
                    <LanguageCurrencyModal compact />

                    <!-- Mobile Search Toggle -->
                    <div v-if="showSearch" ref="mobileSearchTriggerRef">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-lg border border-border/60 bg-transparent text-foreground transition-colors hover:bg-accent/75 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            :aria-expanded="mobileSearchOpen"
                            aria-controls="navbar-search-form"
                            :aria-label="t('header.searchAriaLabel')"
                            @click="toggleMobileSearch"
                        >
                            <X v-if="mobileSearchOpen" class="size-5" />
                            <Search v-else class="size-5" />
                        </button>
                    </div>

                    <!-- Mobile User Avatar Dropdown -->
                    <DropdownMenu v-if="authUser">
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                :aria-label="t('header.accountMenu')"
                                class="relative flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-border/60 transition-all hover:border-primary focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            >
                                <span
                                    class="relative flex size-7 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted"
                                >
                                    <img
                                        v-if="userAvatar && !avatarLoadFailed"
                                        :src="userAvatar"
                                        :alt="authUser.name"
                                        referrerpolicy="no-referrer"
                                        decoding="async"
                                        class="aspect-square size-full object-cover"
                                        @error="avatarLoadFailed = true"
                                    />
                                    <span
                                        v-else
                                        class="text-xs font-semibold text-foreground"
                                    >
                                        {{ userInitials }}
                                    </span>
                                </span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            :side-offset="8"
                            class="w-60 overflow-hidden rounded-xl border border-border bg-popover p-0 text-popover-foreground shadow-xl"
                        >
                            <DropdownMenuLabel class="px-4 py-3 font-normal">
                                <p
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    {{ t('header.loggedInAs') }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-sm font-semibold text-foreground"
                                >
                                    {{ authUser.name }}
                                </p>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator class="m-0 bg-border/70" />
                            <DropdownMenuGroup class="p-1.5">
                                <DropdownMenuItem
                                    v-if="isAdmin"
                                    :as-child="true"
                                    class="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-accent focus:text-accent-foreground"
                                >
                                    <Link
                                        :href="cmsDashboard.url()"
                                        prefetch
                                        class="flex w-full items-center gap-3"
                                    >
                                        <LayoutGrid
                                            class="size-4 text-primary"
                                        />
                                        <span>{{ t('header.dashboard') }}</span>
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    :as-child="true"
                                    class="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-accent focus:text-accent-foreground"
                                >
                                    <Link
                                        :href="profileIndex.url()"
                                        prefetch
                                        class="flex w-full items-center gap-3"
                                    >
                                        <User class="size-4 text-primary" />
                                        <span>{{ t('header.profile') }}</span>
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuGroup>
                            <DropdownMenuSeparator class="m-0 bg-border/70" />
                            <div class="p-1.5">
                                <DropdownMenuItem
                                    class="cursor-pointer gap-3 rounded-lg px-2.5 py-2 text-sm font-medium text-destructive focus:bg-destructive/10 focus:text-destructive"
                                    @select="logout"
                                >
                                    <LogOut class="size-4" />
                                    <span>{{ t('header.logout') }}</span>
                                </DropdownMenuItem>
                            </div>
                        </DropdownMenuContent>
                    </DropdownMenu>

                    <!-- Mobile Side Navigation Drawer -->
                    <Sheet v-model:open="mobileMenuOpen">
                        <SheetTrigger as-child>
                            <button
                                type="button"
                                class="inline-flex size-9 items-center justify-center rounded-lg border border-border/60 bg-transparent text-foreground transition-colors hover:bg-accent/75 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                :aria-label="t('header.openNavMenu')"
                            >
                                <Menu class="size-5" />
                            </button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            class="flex w-[min(85vw,320px)] max-w-[320px] flex-col gap-0 border-r border-border/60 bg-secondary p-0 md:hidden [&>button:last-child]:top-5 [&>button:last-child]:right-5 [&>button:last-child_svg]:size-5"
                        >
                            <SheetHeader
                                class="flex h-16 flex-row items-center border-b border-border/40 px-5 py-0 pr-14 text-left"
                            >
                                <SheetTitle class="sr-only">
                                    {{ appName }}
                                </SheetTitle>
                                <SheetDescription class="sr-only">
                                    {{ t('header.mainNavDesc') }}
                                </SheetDescription>
                                <Link
                                    :href="home().url"
                                    prefetch
                                    class="flex items-center gap-2.5"
                                    @click="closeMobileMenu"
                                >
                                    <img
                                        v-if="appLogo"
                                        :src="appLogo"
                                        :alt="appName"
                                        height="36"
                                        decoding="async"
                                        class="h-9 w-auto max-w-[160px] object-contain object-left"
                                    />
                                    <template v-else>
                                        <div
                                            class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                                        >
                                            <span class="text-lg font-bold">{{
                                                appName.charAt(0)
                                            }}</span>
                                        </div>
                                        <span
                                            class="truncate text-base font-bold text-foreground"
                                            >{{ appName }}</span
                                        >
                                    </template>
                                </Link>
                            </SheetHeader>

                            <nav class="flex flex-1 flex-col px-3 py-4">
                                <div class="space-y-1">
                                    <Link
                                        :href="home().url"
                                        prefetch
                                        class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
                                        :class="
                                            isHomeActive
                                                ? 'bg-primary/15 text-primary'
                                                : 'text-foreground hover:bg-accent hover:text-primary'
                                        "
                                        @click="closeMobileMenu"
                                    >
                                        <span>{{ t('header.topup') }}</span>
                                        <ShoppingBag class="size-4 shrink-0" />
                                    </Link>
                                    <Link
                                        :href="transactionCheck().url"
                                        prefetch
                                        class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
                                        :class="
                                            isTransactionActive
                                                ? 'bg-primary/15 text-primary'
                                                : 'text-foreground hover:bg-accent hover:text-primary'
                                        "
                                        @click="closeMobileMenu"
                                    >
                                        <span>{{
                                            t('header.checkTransaction')
                                        }}</span>
                                        <Receipt class="size-4 shrink-0" />
                                    </Link>
                                </div>

                                <div
                                    class="mt-6 space-y-1 border-t border-border/40 pt-4"
                                >
                                    <template v-if="!authUser">
                                        <Link
                                            :href="login().url"
                                            class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-primary"
                                            @click="closeMobileMenu"
                                        >
                                            <span>{{ t('header.login') }}</span>
                                            <LogIn
                                                class="size-4 shrink-0 text-muted-foreground"
                                            />
                                        </Link>
                                        <Link
                                            href="/register"
                                            class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-primary"
                                            @click="closeMobileMenu"
                                        >
                                            <span>{{
                                                t('header.register')
                                            }}</span>
                                            <UserPlus
                                                class="size-4 shrink-0 text-muted-foreground"
                                            />
                                        </Link>
                                    </template>
                                    <button
                                        v-else
                                        type="button"
                                        class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left text-sm font-medium text-destructive transition-colors hover:bg-destructive/10"
                                        @click="logout"
                                    >
                                        <span>{{ t('header.logout') }}</span>
                                        <LogOut class="size-4 shrink-0" />
                                    </button>
                                </div>

                                <!-- Mobile Theme Selector -->
                                <div
                                    class="mt-auto border-t border-border/40 pt-4"
                                >
                                    <p
                                        class="mb-2 px-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                                    >
                                        {{ t('header.themeTitle') }}
                                    </p>
                                    <div
                                        class="grid grid-cols-3 gap-1 px-1 sm:gap-1.5"
                                    >
                                        <button
                                            type="button"
                                            class="flex items-center justify-center gap-1 rounded-lg border px-1.5 py-2 text-[11px] font-medium transition-colors sm:gap-1.5 sm:px-2 sm:text-xs"
                                            :class="
                                                appearance === 'light'
                                                    ? 'border-primary bg-primary/15 text-primary'
                                                    : 'border-border/50 text-muted-foreground hover:bg-accent hover:text-foreground'
                                            "
                                            @click="updateAppearance('light')"
                                        >
                                            <Sun class="size-3.5 shrink-0" />
                                            <span>{{
                                                t('header.themeLight')
                                            }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="flex items-center justify-center gap-1 rounded-lg border px-1.5 py-2 text-[11px] font-medium transition-colors sm:gap-1.5 sm:px-2 sm:text-xs"
                                            :class="
                                                appearance === 'dark'
                                                    ? 'border-primary bg-primary/15 text-primary'
                                                    : 'border-border/50 text-muted-foreground hover:bg-accent hover:text-foreground'
                                            "
                                            @click="updateAppearance('dark')"
                                        >
                                            <Moon class="size-3.5 shrink-0" />
                                            <span>{{
                                                t('header.themeDark')
                                            }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="flex items-center justify-center gap-1 rounded-lg border px-1.5 py-2 text-[11px] font-medium transition-colors sm:gap-1.5 sm:px-2 sm:text-xs"
                                            :class="
                                                appearance === 'system'
                                                    ? 'border-primary bg-primary/15 text-primary'
                                                    : 'border-border/50 text-muted-foreground hover:bg-accent hover:text-foreground'
                                            "
                                            @click="updateAppearance('system')"
                                        >
                                            <Monitor
                                                class="size-3.5 shrink-0"
                                            />
                                            <span>{{
                                                t('header.themeSystem')
                                            }}</span>
                                        </button>
                                    </div>
                                </div>
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Desktop Navigation Bar -->
        <nav
            :aria-label="t('header.mainNavLabel')"
            class="hidden h-10 w-full border-b border-border/40 md:block"
        >
            <div
                class="mx-auto flex h-full max-w-7xl items-center justify-between px-4 lg:px-6"
            >
                <div class="flex h-full items-center gap-6">
                    <Link
                        :href="home().url"
                        prefetch
                        class="relative inline-flex h-full items-center gap-2 text-sm font-medium transition-colors"
                        :class="
                            isHomeActive
                                ? 'text-primary'
                                : 'text-foreground/90 hover:text-primary'
                        "
                    >
                        <ShoppingBag aria-hidden="true" class="size-4" />
                        <span>{{ t('header.topup') }}</span>
                        <span
                            v-if="isHomeActive"
                            class="absolute inset-x-0 bottom-0 h-[2px] bg-primary"
                        />
                    </Link>

                    <Link
                        :href="transactionCheck().url"
                        prefetch
                        class="relative inline-flex h-full items-center gap-2 text-sm font-medium transition-colors"
                        :class="
                            isTransactionActive
                                ? 'text-primary'
                                : 'text-foreground/90 hover:text-primary'
                        "
                    >
                        <Receipt aria-hidden="true" class="size-4" />
                        <span>{{ t('header.checkTransaction') }}</span>
                        <span
                            v-if="isTransactionActive"
                            class="absolute inset-x-0 bottom-0 h-[2px] bg-primary"
                        />
                    </Link>
                </div>

                <!-- Desktop Right Auth / User Menu -->
                <div class="flex h-full items-center gap-5">
                    <template v-if="!authUser">
                        <Link
                            :href="login().url"
                            class="relative inline-flex h-full items-center gap-2 text-sm font-medium text-foreground/90 transition-colors hover:text-primary"
                        >
                            <LogIn aria-hidden="true" class="size-4" />
                            <span>{{ t('header.login') }}</span>
                        </Link>
                        <Link
                            href="/register"
                            class="relative inline-flex h-full items-center gap-2 text-sm font-medium text-foreground/90 transition-colors hover:text-primary"
                        >
                            <UserPlus aria-hidden="true" class="size-4" />
                            <span>{{ t('header.register') }}</span>
                        </Link>
                    </template>

                    <DropdownMenu v-else>
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                :aria-label="t('header.accountMenu')"
                                class="inline-flex h-8 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm font-medium text-foreground transition-colors hover:bg-accent/70 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            >
                                <span
                                    class="relative flex size-6 shrink-0 items-center justify-center overflow-hidden rounded-full bg-muted ring-1 ring-border/70"
                                >
                                    <img
                                        v-if="userAvatar && !avatarLoadFailed"
                                        :src="userAvatar"
                                        :alt="authUser.name"
                                        referrerpolicy="no-referrer"
                                        decoding="async"
                                        class="aspect-square size-full object-cover"
                                        @error="avatarLoadFailed = true"
                                    />
                                    <span
                                        v-else
                                        class="text-[11px] font-semibold text-foreground"
                                    >
                                        {{ userInitials }}
                                    </span>
                                </span>
                                <span class="max-w-[140px] truncate">{{
                                    authUser.name
                                }}</span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            :side-offset="8"
                            class="w-60 overflow-hidden rounded-xl border border-border bg-popover p-0 text-popover-foreground shadow-xl"
                        >
                            <DropdownMenuLabel class="px-4 py-3 font-normal">
                                <p
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    {{ t('header.loggedInAs') }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-sm font-semibold text-foreground"
                                >
                                    {{ authUser.name }}
                                </p>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator class="m-0 bg-border/70" />
                            <DropdownMenuGroup class="p-1.5">
                                <DropdownMenuItem
                                    v-if="isAdmin"
                                    :as-child="true"
                                    class="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-accent focus:text-accent-foreground"
                                >
                                    <Link
                                        :href="cmsDashboard.url()"
                                        prefetch
                                        class="flex w-full items-center gap-3"
                                    >
                                        <LayoutGrid
                                            class="size-4 text-primary"
                                        />
                                        <span>{{ t('header.dashboard') }}</span>
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    :as-child="true"
                                    class="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-accent focus:text-accent-foreground"
                                >
                                    <Link
                                        :href="profileIndex.url()"
                                        prefetch
                                        class="flex w-full items-center gap-3"
                                    >
                                        <User class="size-4 text-primary" />
                                        <span>{{ t('header.profile') }}</span>
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuGroup>
                            <DropdownMenuSeparator class="m-0 bg-border/70" />
                            <div class="p-1.5">
                                <DropdownMenuItem
                                    class="cursor-pointer gap-3 rounded-lg px-2.5 py-2 text-sm font-medium text-destructive focus:bg-destructive/10 focus:text-destructive"
                                    @select="logout"
                                >
                                    <LogOut class="size-4" />
                                    <span>{{ t('header.logout') }}</span>
                                </DropdownMenuItem>
                            </div>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </nav>
    </header>
</template>
