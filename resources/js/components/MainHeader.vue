<script setup lang="ts">
import {
    search as searchBrands,
    show as showBrand,
} from '@/actions/App/Http/Controllers/Main/BrandController';
import { index as homeIndex } from '@/actions/App/Http/Controllers/Main/HomeController';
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
import { useSwal } from '@/composables/useSwal';
import { logout as logoutRoute } from '@/routes';
import { dashboard as cmsDashboard } from '@/routes/cms';
import { index as profileIndex } from '@/routes/main/profile';
import { Link, router, usePage } from '@inertiajs/vue3';
import { onClickOutside, useDebounceFn } from '@vueuse/core';
import axios from 'axios';
import {
    ArrowLeft,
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
import Button from './ui/button/Button.vue';

interface Props {
    showSearch?: boolean;
    showBackButton?: boolean;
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

// Reactive store branding so persistent layout updates automatically
const appName = computed(() => page.props.setting?.title || 'GameStore');
const appLogo = computed(() => page.props.setting?.logo);

withDefaults(defineProps<Props>(), {
    showSearch: true,
    showBackButton: false,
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
        return parsed.pathname === '/'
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

const goBack = () => {
    router.visit('/');
};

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
        title: 'Apakah Anda yakin ingin keluar?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, keluar',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(logoutRoute.url());
        }
    });
};
</script>

<template>
    <header class="border-b border-border/50 bg-card shadow-sm">
        <div class="mx-auto max-w-7xl px-4 py-4">
            <div
                class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 md:flex-nowrap"
            >
                <!-- Logo -->
                <Link
                    href="/"
                    prefetch
                    class="order-1 flex shrink-0 items-center gap-2"
                >
                    <img
                        v-if="appLogo"
                        :src="appLogo"
                        :alt="appName"
                        width="120"
                        height="40"
                        decoding="async"
                        class="h-10 w-auto max-w-[180px] rounded-lg object-contain"
                    />
                    <div
                        v-else
                        class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary"
                    >
                        <span class="text-xl font-bold text-white">{{
                            appName.charAt(0)
                        }}</span>
                    </div>
                    <span
                        class="hidden text-xl font-bold text-foreground md:inline"
                    >
                        {{ appName }}
                    </span>
                </Link>

                <!-- Search Bar -->
                <div
                    v-if="showSearch"
                    ref="searchContainerRef"
                    :class="[
                        'relative order-3 w-full basis-full md:order-2 md:block md:max-w-md md:flex-1 md:basis-auto',
                        mobileSearchOpen ? 'block' : 'hidden',
                    ]"
                >
                    <form
                        id="navbar-search-form"
                        role="search"
                        class="relative"
                        @submit.prevent="submitSearch"
                    >
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            :model-value="searchQuery"
                            type="text"
                            role="combobox"
                            aria-label="Cari game atau produk"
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
                            placeholder="Cari game atau produk..."
                            class="w-full border-border/60 bg-background/60 pr-9 pl-9 text-foreground placeholder:text-muted-foreground"
                            @update:model-value="handleSearchInput"
                            @focus="handleSearchFocus"
                            @keydown="handleSearchKeydown"
                        />
                        <Loader2
                            v-if="isSearching"
                            class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 animate-spin text-muted-foreground"
                        />
                        <button
                            v-else-if="searchQuery.length > 0"
                            type="button"
                            aria-label="Hapus pencarian"
                            class="absolute top-1/2 right-2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            @click="clearSearch"
                        >
                            <X class="h-3.5 w-3.5" />
                        </button>
                    </form>

                    <!-- Live Search Results Dropdown -->
                    <div
                        v-if="isDropdownOpen && trimmedQuery.length > 0"
                        id="navbar-search-results"
                        class="absolute top-full right-0 left-0 z-50 mt-2 overflow-hidden rounded-xl border border-border bg-popover text-popover-foreground shadow-lg"
                    >
                        <div
                            v-if="isSearching && searchResults.length === 0"
                            role="status"
                            aria-live="polite"
                            class="flex items-center gap-2 px-4 py-3 text-sm text-muted-foreground"
                        >
                            <Loader2
                                aria-hidden="true"
                                class="h-4 w-4 animate-spin"
                            />
                            <span>Mencari...</span>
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
                                            class="h-10 w-10 shrink-0 rounded-md bg-muted object-cover"
                                            loading="lazy"
                                            decoding="async"
                                        />
                                        <div
                                            v-else
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground"
                                        >
                                            <ShoppingBag
                                                class="h-4 w-4 opacity-50"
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
                                class="flex w-full items-center justify-center gap-1.5 border-t border-border/60 bg-muted/40 px-4 py-2.5 text-xs font-medium text-primary transition-colors hover:bg-muted"
                                @click="submitSearch"
                            >
                                <Search class="h-3.5 w-3.5" />
                                <span class="truncate">
                                    Lihat semua hasil untuk "{{ trimmedQuery }}"
                                </span>
                            </button>
                        </template>

                        <div
                            v-else-if="searchError"
                            role="status"
                            aria-live="polite"
                            class="px-4 py-3 text-sm text-muted-foreground"
                        >
                            Gagal memuat hasil pencarian. Tekan Enter untuk
                            mencari.
                        </div>

                        <div
                            v-else-if="hasSearched"
                            role="status"
                            aria-live="polite"
                            class="px-4 py-4 text-center text-sm text-muted-foreground"
                        >
                            Game atau produk tidak ditemukan
                        </div>
                    </div>
                </div>

                <!-- Spacer when search is hidden -->
                <div v-else class="hidden flex-1 md:order-2 md:block"></div>

                <!-- Desktop Navigation -->
                <nav
                    class="hidden shrink-0 items-center gap-6 md:order-3 md:flex"
                >
                    <Link
                        href="/"
                        prefetch
                        class="text-sm font-medium text-foreground hover:text-primary"
                    >
                        Beranda
                    </Link>
                    <Link
                        href="/transaction"
                        prefetch
                        class="text-sm font-medium text-foreground hover:text-primary"
                    >
                        Cek Transaksi
                    </Link>
                </nav>

                <!-- Right side container for mobile -->
                <div
                    class="order-2 flex shrink-0 items-center gap-1.5 md:order-4 md:gap-2"
                >
                    <!-- Mobile Search Toggle Button -->
                    <div
                        v-if="showSearch"
                        ref="mobileSearchTriggerRef"
                        class="md:hidden"
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="h-9 w-9 rounded-full border-0"
                            :aria-expanded="mobileSearchOpen"
                            aria-controls="navbar-search-form"
                            aria-label="Cari game atau produk"
                            @click="toggleMobileSearch"
                        >
                            <X
                                v-if="mobileSearchOpen"
                                class="h-[1.2rem] w-[1.2rem]"
                            />
                            <Search v-else class="h-[1.2rem] w-[1.2rem]" />
                        </Button>
                    </div>

                    <!-- Theme Switcher -->
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-9 w-9 rounded-full border-0"
                            >
                                <Sun
                                    v-if="appearance === 'light'"
                                    class="h-[1.2rem] w-[1.2rem] scale-100 rotate-0 transition-all dark:scale-0 dark:-rotate-90"
                                />
                                <Moon
                                    v-else-if="appearance === 'dark'"
                                    class="absolute h-[1.2rem] w-[1.2rem] scale-0 rotate-90 transition-all dark:scale-100 dark:rotate-0"
                                />
                                <Monitor v-else class="h-[1.2rem] w-[1.2rem]" />
                                <span class="sr-only">Ubah tema</span>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                @click="updateAppearance('light')"
                            >
                                <Sun class="mr-2 h-4 w-4" />
                                <span>Terang</span>
                            </DropdownMenuItem>
                            <DropdownMenuItem @click="updateAppearance('dark')">
                                <Moon class="mr-2 h-4 w-4" />
                                <span>Gelap</span>
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                @click="updateAppearance('system')"
                            >
                                <Monitor class="mr-2 h-4 w-4" />
                                <span>Sistem</span>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>

                    <!-- Authenticated User Avatar Dropdown -->
                    <DropdownMenu v-if="authUser">
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                aria-label="Menu akun"
                                class="relative flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-full ring-1 ring-border/70 transition-all hover:ring-2 hover:ring-primary/70 focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                            >
                                <span
                                    class="relative flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-secondary"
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
                                        class="text-xs font-semibold text-secondary-foreground"
                                    >
                                        {{ userInitials }}
                                    </span>
                                </span>
                            </button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            :side-offset="8"
                            class="w-60 overflow-hidden rounded-xl border border-border/80 bg-popover p-0 text-popover-foreground shadow-lg"
                        >
                            <DropdownMenuLabel class="px-4 py-3 font-normal">
                                <p
                                    class="text-sm font-semibold text-foreground"
                                >
                                    Telah masuk sebagai
                                </p>
                                <p
                                    class="mt-0.5 truncate text-sm font-medium text-foreground/90"
                                >
                                    {{ authUser.name }}
                                </p>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator class="m-0 bg-border/70" />
                            <DropdownMenuGroup class="p-1.5">
                                <DropdownMenuItem
                                    v-if="isAdmin"
                                    :as-child="true"
                                    class="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-secondary focus:text-secondary-foreground"
                                >
                                    <Link
                                        :href="cmsDashboard.url()"
                                        prefetch
                                        class="flex w-full items-center gap-3"
                                    >
                                        <LayoutGrid
                                            class="size-4 text-muted-foreground"
                                        />
                                        <span>Dashboard</span>
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    :as-child="true"
                                    class="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-secondary focus:text-secondary-foreground"
                                >
                                    <Link
                                        :href="profileIndex.url()"
                                        prefetch
                                        class="flex w-full items-center gap-3"
                                    >
                                        <User
                                            class="size-4 text-muted-foreground"
                                        />
                                        <span>Profil</span>
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuGroup>
                            <DropdownMenuSeparator class="m-0 bg-border/70" />
                            <div class="p-1.5">
                                <DropdownMenuItem
                                    class="cursor-pointer gap-3 rounded-lg px-2.5 py-2 text-sm font-medium focus:bg-secondary focus:text-secondary-foreground"
                                    @select="logout"
                                >
                                    <LogOut
                                        class="size-4 text-muted-foreground"
                                    />
                                    <span>Keluar</span>
                                </DropdownMenuItem>
                            </div>
                        </DropdownMenuContent>
                    </DropdownMenu>

                    <!-- Mobile Side Navigation Overlay -->
                    <Sheet v-if="!showBackButton" v-model:open="mobileMenuOpen">
                        <SheetTrigger as-child>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-9 w-9 md:hidden"
                                aria-label="Buka menu navigasi"
                            >
                                <Menu class="h-5 w-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            class="w-[80vw] max-w-[320px] gap-0 border-r border-border/50 bg-card p-0 md:hidden [&>button:last-child]:top-5 [&>button:last-child]:right-5 [&>button:last-child_svg]:size-5"
                        >
                            <SheetHeader
                                class="flex h-16 flex-row items-center border-b border-dashed border-border/60 px-6 py-0 pr-14 text-left"
                            >
                                <SheetTitle class="sr-only">
                                    {{ appName }}
                                </SheetTitle>
                                <SheetDescription class="sr-only">
                                    Menu navigasi utama
                                </SheetDescription>
                                <Link
                                    href="/"
                                    prefetch
                                    class="flex items-center gap-2"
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
                                            class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary"
                                        >
                                            <span
                                                class="text-lg font-bold text-white"
                                                >{{ appName.charAt(0) }}</span
                                            >
                                        </div>
                                        <span
                                            class="truncate text-base font-bold text-foreground"
                                            >{{ appName }}</span
                                        >
                                    </template>
                                </Link>
                            </SheetHeader>

                            <nav class="flex flex-col px-3 py-4">
                                <Link
                                    href="/"
                                    prefetch
                                    class="flex items-center justify-between rounded-lg px-3 py-3 text-[15px] font-medium text-foreground transition-colors hover:bg-muted/60 hover:text-primary"
                                    @click="closeMobileMenu"
                                >
                                    <span>Beranda</span>
                                    <ShoppingBag
                                        class="h-5 w-5 shrink-0 text-muted-foreground"
                                    />
                                </Link>
                                <Link
                                    href="/transaction"
                                    prefetch
                                    class="flex items-center justify-between rounded-lg px-3 py-3 text-[15px] font-medium text-foreground transition-colors hover:bg-muted/60 hover:text-primary"
                                    @click="closeMobileMenu"
                                >
                                    <span>Cek Transaksi</span>
                                    <Receipt
                                        class="h-5 w-5 shrink-0 text-muted-foreground"
                                    />
                                </Link>

                                <div class="mt-6 flex flex-col">
                                    <template v-if="!authUser">
                                        <Link
                                            href="/login"
                                            class="flex items-center justify-between rounded-lg px-3 py-3 text-[15px] font-medium text-foreground transition-colors hover:bg-muted/60 hover:text-primary"
                                            @click="closeMobileMenu"
                                        >
                                            <span>Masuk</span>
                                            <LogIn
                                                class="h-5 w-5 shrink-0 text-muted-foreground"
                                            />
                                        </Link>
                                        <Link
                                            href="/register"
                                            class="flex items-center justify-between rounded-lg px-3 py-3 text-[15px] font-medium text-foreground transition-colors hover:bg-muted/60 hover:text-primary"
                                            @click="closeMobileMenu"
                                        >
                                            <span>Daftar</span>
                                            <UserPlus
                                                class="h-5 w-5 shrink-0 text-muted-foreground"
                                            />
                                        </Link>
                                    </template>
                                    <button
                                        v-else
                                        type="button"
                                        class="flex w-full items-center justify-between rounded-lg px-3 py-3 text-left text-[15px] font-medium text-foreground transition-colors hover:bg-muted/60 hover:text-primary"
                                        @click="logout"
                                    >
                                        <span>Keluar</span>
                                        <LogOut
                                            class="h-5 w-5 shrink-0 text-muted-foreground"
                                        />
                                    </button>
                                </div>
                            </nav>
                        </SheetContent>
                    </Sheet>

                    <!-- Back Button -->
                    <button
                        v-if="showBackButton"
                        type="button"
                        aria-label="Kembali"
                        class="flex items-center gap-2 text-sm font-medium text-foreground hover:text-primary"
                        @click="goBack"
                    >
                        <ArrowLeft aria-hidden="true" class="h-4 w-4" />
                        <span class="hidden md:inline">Kembali</span>
                    </button>

                    <!-- Auth Buttons -->
                    <div
                        v-if="!authUser"
                        class="hidden items-center gap-2 md:flex"
                    >
                        <Button variant="outline" as-child>
                            <Link href="/login">
                                <LogIn aria-hidden="true" class="h-4 w-4" />
                                <span>MASUK</span>
                            </Link>
                        </Button>
                        <Button variant="outline" as-child>
                            <Link href="/register">
                                <UserPlus aria-hidden="true" class="h-4 w-4" />
                                <span>DAFTAR</span>
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </header>
</template>
