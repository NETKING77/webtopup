import '../css/app.css';

import { createInertiaApp, usePage } from '@inertiajs/vue3';
import { putConfig, renderApp } from '@inertiaui/modal-vue';
import 'dayjs/locale/en';
import 'dayjs/locale/id';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp } from 'vue';
import { initializeTheme } from './composables/useAppearance';
import { initializeCurrency } from './composables/useCurrency';
import { initializeLocale } from './composables/useLocale';

initializeLocale();
initializeCurrency();

const defaultAppName = import.meta.env.VITE_APP_NAME || 'GGStore.Id';

createInertiaApp({
    title: (title) => {
        let siteName = defaultAppName;
        try {
            const pageName = usePage().props?.name;
            if (typeof pageName === 'string' && pageName.length > 0) {
                siteName = pageName;
            }
        } catch {
            // Fallback to defaultAppName before Inertia page context is initialized
        }

        if (!title || title === siteName) {
            return siteName;
        }

        return `${title} - ${siteName}`;
    },
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: renderApp(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#f97316',
    },
});

putConfig({
    type: 'modal',
    navigate: false,
    modal: {
        closeButton: true,
        closeExplicitly: false,
        maxWidth: '2xl',
        paddingClasses: 'p-2.5 sm:p-5',
        panelClasses: 'bg-(--background) rounded-xl border border-(--border)',
        position: 'center',
    },
    slideover: {
        closeButton: true,
        closeExplicitly: false,
        maxWidth: '2xl',
        paddingClasses: 'p-2.5 sm:p-5',
        panelClasses:
            'bg-(--background) min-h-screen border-l border-(--border)',
        position: 'right',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
