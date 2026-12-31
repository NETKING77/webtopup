import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.ts'],
            ssr: 'resources/js/ssr.ts',
            refresh: true,
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
                compilerOptions: {
                    isCustomElement: (tag) =>
                        tag === 'vue-advanced-chat' ||
                        tag === 'emoji-picker',
                },
            },
        }),
    ],
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    const normalized = id.replace(/\\/g, '/');

                    if (normalized.includes('/node_modules/')) {
                        if (
                            normalized.includes('/node_modules/vue/') ||
                            normalized.includes('/node_modules/@vue/') ||
                            normalized.includes('/node_modules/@inertiajs/') ||
                            normalized.includes('/node_modules/@inertiaui/') ||
                            normalized.includes('/node_modules/axios/') ||
                            normalized.includes('/node_modules/dayjs/')
                        ) {
                            return 'vendor-core';
                        }

                        if (
                            normalized.includes('/node_modules/reka-ui/') ||
                            normalized.includes('/node_modules/@vueuse/') ||
                            normalized.includes('/node_modules/@floating-ui/') ||
                            normalized.includes('/node_modules/clsx/') ||
                            normalized.includes('/node_modules/tailwind-merge/') ||
                            normalized.includes(
                                '/node_modules/class-variance-authority/',
                            )
                        ) {
                            return 'vendor-ui';
                        }

                        if (normalized.includes('/node_modules/@tanstack/')) {
                            return 'vendor-tanstack';
                        }

                        return undefined;
                    }

                    const isHeavyUiPrimitive =
                        normalized.includes('/resources/js/components/ui/quil-editor/') ||
                        normalized.includes('/resources/js/components/ui/input-otp/') ||
                        normalized.includes('/resources/js/components/ui/combobox/') ||
                        normalized.includes('/resources/js/components/ui/sidebar/') ||
                        normalized.includes('/resources/js/components/ui/table/');

                    if (
                        (normalized.includes('/resources/js/components/ui/') &&
                            !isHeavyUiPrimitive) ||
                        normalized.includes('/resources/js/lib/utils.ts') ||
                        normalized.includes('/resources/js/composables/useSwal.ts') ||
                        normalized.includes(
                            '/resources/js/composables/useAppearance.ts',
                        )
                    ) {
                        return 'ui-primitives';
                    }

                    if (
                        normalized.includes('/resources/js/layouts/AppLayout.vue') ||
                        normalized.includes('/resources/js/layouts/app/') ||
                        normalized.includes('/resources/js/components/AppSidebar') ||
                        normalized.includes('/resources/js/components/AppShell.vue') ||
                        normalized.includes('/resources/js/components/AppContent.vue') ||
                        normalized.includes('/resources/js/components/AppLogo') ||
                        normalized.includes('/resources/js/components/NavMain.vue') ||
                        normalized.includes('/resources/js/components/NavFooter.vue') ||
                        normalized.includes('/resources/js/components/NavUser.vue') ||
                        normalized.includes('/resources/js/components/UserInfo.vue') ||
                        normalized.includes(
                            '/resources/js/components/UserMenuContent.vue',
                        ) ||
                        normalized.includes('/resources/js/components/Breadcrumbs.vue') ||
                        normalized.includes('/resources/js/components/Icon.vue') ||
                        normalized.includes('/resources/js/components/Heading.vue') ||
                        normalized.includes('/resources/js/components/ResourceTable.vue') ||
                        normalized.includes(
                            '/resources/js/composables/useBreadcrumbs.ts',
                        ) ||
                        normalized.includes(
                            '/resources/js/composables/usePermission.ts',
                        ) ||
                        normalized.includes('/resources/js/composables/useFilter.ts') ||
                        normalized.includes('/resources/js/composables/useInitials.ts')
                    ) {
                        return 'cms-shared';
                    }

                    if (
                        normalized.includes('/resources/js/layouts/MainLayout.vue') ||
                        normalized.includes('/resources/js/components/MainHeader.vue') ||
                        normalized.includes('/resources/js/components/MainFooter.vue') ||
                        normalized.includes('/resources/js/components/BrandCard.vue') ||
                        normalized.includes(
                            '/resources/js/composables/useMainLayout.ts',
                        )
                    ) {
                        return 'main-shared';
                    }

                    return undefined;
                },
            },
        },
    },
});
