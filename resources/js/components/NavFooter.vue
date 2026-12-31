<script setup lang="ts">
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { toUrl, urlIsActive } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';

interface Props {
    items: NavItem[];
    class?: string;
}

defineProps<Props>();

const page = usePage();
</script>

<template>
    <SidebarGroup
        :class="`group-data-[collapsible=icon]:p-0 ${$props.class || ''}`"
    >
        <SidebarGroupContent>
            <SidebarMenu>
                <SidebarMenuItem v-for="item in items" :key="item.name">
                    <SidebarMenuButton
                        class="text-sidebar-foreground hover:text-sidebar-foreground/80"
                        :tooltip="item.name"
                        :is-active="
                            !item.external &&
                            (item.isActive ||
                                urlIsActive(
                                    item.active_pattern ?? toUrl(item.url),
                                    page.url,
                                ))
                        "
                        as-child
                    >
                        <a
                            v-if="item.external"
                            :href="toUrl(item.url)"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <Icon :name="item.icon" v-if="item.icon" />
                            <span>{{ item.name }}</span>
                        </a>
                        <Link v-else :href="item.url" prefetch>
                            <Icon :name="item.icon" v-if="item.icon" />
                            <span>{{ item.name }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroupContent>
    </SidebarGroup>
</template>
