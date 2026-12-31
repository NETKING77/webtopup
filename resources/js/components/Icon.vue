<script setup lang="ts">
import { cn } from '@/lib/utils';
import {
    Archive,
    BarChart3,
    Bell,
    BookOpen,
    Box,
    Calendar,
    CheckCircle,
    Circle,
    ClipboardList,
    CreditCard,
    Database,
    File,
    FileText,
    Folder,
    FolderOpen,
    Gamepad2,
    Gift,
    Globe,
    Headphones,
    Headset,
    HelpCircle,
    Home,
    Image,
    Inbox,
    Key,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    List,
    Lock,
    Mail,
    Menu,
    MessageCircle,
    MessageSquare,
    Package,
    Receipt,
    Server,
    Settings,
    Shield,
    ShieldCheck,
    ShoppingCart,
    Sliders,
    Store,
    Tag,
    Ticket,
    Truck,
    User,
    Users,
    Wallet,
    Wrench,
} from 'lucide-vue-next';
import { computed, type Component } from 'vue';

interface Props {
    name?: string;
    class?: string;
    size?: number | string;
    color?: string;
    strokeWidth?: number | string;
}

const iconRegistry: Record<string, Component> = {
    Archive,
    BarChart3,
    Bell,
    BookOpen,
    Box,
    Calendar,
    CheckCircle,
    Circle,
    ClipboardList,
    CreditCard,
    Database,
    File,
    FileText,
    Folder,
    FolderOpen,
    Gamepad2,
    Gift,
    Globe,
    Headphones,
    Headset,
    HelpCircle,
    Home,
    Image,
    Inbox,
    Key,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    List,
    Lock,
    Mail,
    Menu,
    MessageCircle,
    MessageSquare,
    Package,
    Receipt,
    Server,
    Settings,
    Shield,
    ShieldCheck,
    ShoppingCart,
    Sliders,
    Store,
    Tag,
    Ticket,
    Truck,
    User,
    Users,
    Wallet,
    Wrench,
};

const props = withDefaults(defineProps<Props>(), {
    class: '',
    size: 16,
    strokeWidth: 2,
});

const className = computed(() => cn('h-4 w-4', props.class));

const icon = computed<Component | null>(() => {
    if (!props.name) {
        return null;
    }

    const iconName = props.name.charAt(0).toUpperCase() + props.name.slice(1);

    return iconRegistry[iconName] ?? Circle;
});
</script>

<template>
    <component
        v-if="icon"
        :is="icon"
        :class="className"
        :size="size"
        :stroke-width="strokeWidth"
        :color="color"
    />
</template>
