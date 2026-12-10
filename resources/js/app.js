import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h, ref } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import SnowfallOverlay from './Frontend/Components/SnowfallOverlay.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => {
        const pages = import.meta.glob([
            './Frontend/Pages/**/*.vue',
            './Backend/Pages/**/*.vue',
            './Pages/**/*.vue',
            './*.vue'
        ]);
        
        const possiblePaths = [
            `./${name}.vue`,
            `./Frontend/Pages/${name}.vue`,
            `./Backend/Pages/${name}.vue`,
            `./Pages/${name}.vue`,
        ];

        for (const path of possiblePaths) {
            if (pages[path]) {
                return resolvePageComponent(path, pages);
            }
        }

        return resolvePageComponent(`./Frontend/Pages/${name}.vue`, pages);
    },
    setup({ el, App, props, plugin }) {
        const isFrontendPage = ref(
            (props.initialPage?.component || '').startsWith('Frontend/')
        );

        router.on('navigate', (event) => {
            const component = event.detail?.page?.component || '';
            isFrontendPage.value = component.startsWith('Frontend/');
        });

        return createApp({
            render: () => [
                h(App, props),
                isFrontendPage.value ? h(SnowfallOverlay) : null,
            ],
        })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#2196F3',
    },
});
