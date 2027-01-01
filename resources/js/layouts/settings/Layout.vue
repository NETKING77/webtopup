<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { toUrl, urlIsActive } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { show } from '@/routes/two-factor';
import { edit as editPassword } from '@/routes/user-password';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';

const sidebarNavItems: NavItem[] = [
    {
        name: 'Profil',
        url: editProfile(),
        active_pattern: '/settings/profile',
    },
    {
        name: 'Kata Sandi',
        url: editPassword(),
        active_pattern: '/settings/password',
    },
    {
        name: 'Autentikasi 2FA',
        url: show(),
        active_pattern: '/settings/two-factor',
    },
    {
        name: 'Tampilan',
        url: editAppearance(),
        active_pattern: '/settings/appearance',
    },
];

const currentPath = typeof window !== undefined ? window.location.pathname : '';
</script>

<template>
    <div class="mx-auto w-full max-w-5xl py-2 sm:py-4">
        <Heading
            title="Pengaturan"
            description="Kelola pengaturan profil dan akun Anda"
        />

        <div class="flex flex-col lg:flex-row lg:gap-12">
            <aside class="w-full lg:w-48 lg:shrink-0">
                <nav
                    class="flex flex-wrap gap-1 lg:flex-col lg:gap-0 lg:space-y-1"
                >
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.url)"
                        variant="ghost"
                        :class="[
                            'justify-start lg:w-full',
                            {
                                'bg-muted': urlIsActive(
                                    item.active_pattern,
                                    currentPath,
                                ),
                            },
                        ]"
                        as-child
                    >
                        <Link :href="item.url">
                            <component :is="item.icon" class="h-4 w-4" />
                            {{ item.name }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-5 lg:hidden" />

            <div class="min-w-0 flex-1 md:max-w-2xl">
                <section class="max-w-xl space-y-10 sm:space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
