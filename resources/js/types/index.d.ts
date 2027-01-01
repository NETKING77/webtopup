import { InertiaLinkProps } from '@inertiajs/vue3';
import { SettingValue } from './cms/setting';

interface PaginationItem<T> {
    data: T[];
    current_page: number;
    first_page_url: string | null;
    from: number;
    last_page: number;
    last_page_url: string | null;
    links: Array<{
        url: string | null;
        page: number | null;
        label: string;
        active: boolean;
    }>;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number;
    total: number;
}

export interface Auth {
    user: User;
    menus?: NavItem[];
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    name: string;
    url: string | InertiaLinkProps['href'];
    icon?: string;
    isActive?: boolean;
    active_pattern?: string[] | string;
    sub_menu?: NavItem[];
    external?: boolean;
}

export type AppPageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    name: string;
    locale?: 'id' | 'en';
    currency?: 'IDR' | 'USD';
    exchange_rate?: {
        usd_to_idr: number;
        source: 'auto' | 'manual' | 'fallback';
        mode: 'auto' | 'manual';
        updated_at: string | null;
    };
    quote?: { message: string; author: string } | null;
    auth: Auth;
    setting: SettingValue;
    app_url: string;
    sidebarOpen: boolean;
    turnstile?: {
        site_key: string | null;
    };
    features?: {
        google_oauth: boolean;
        ai_support: boolean;
        payment_gateway: string;
    };
};

export interface User {
    id: number;
    name: string;
    email: string;
    phone?: string;
    avatar?: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    permissions?: string[];
    roles?: string[];
}

export type BreadcrumbItemType = BreadcrumbItem;
