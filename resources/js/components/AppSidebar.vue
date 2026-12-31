<script setup lang="ts">
import { index as dashboard } from '@/actions/App/Http/Controllers/Cms/DashboardController';
import { index as helpIndex } from '@/actions/App/Http/Controllers/Cms/HelpController';
import SafeLogViewerController from '@/actions/App/Http/Controllers/Cms/SafeLogViewerController';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { type AppPageProps, type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

// Get navigation items reactively so persistent layout stays up to date
const page = usePage<AppPageProps>();

const mainNavItems = computed<NavItem[]>(() => page.props.auth?.menus ?? []);

const isSuperadmin = computed<boolean>(
    () => page.props.auth?.user?.roles?.includes('superadmin') ?? false,
);

const footerNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [];

    if (isSuperadmin.value) {
        items.push({
            name: 'Log',
            url: SafeLogViewerController().url,
            icon: 'FileText',
            external: true,
        });
    }

    items.push({
        name: 'Bantuan',
        url: helpIndex().url,
        icon: 'HelpCircle',
        active_pattern: helpIndex().url,
    });

    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()" prefetch>
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
