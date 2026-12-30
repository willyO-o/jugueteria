import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import StorefrontLayout from './Layouts/StorefrontLayout.vue';
import AdminLayout from './Layouts/AdminLayout.vue';
import can from './Directives/can.js';

// El nombre de la tienda se cambia desde el panel: manda el que trae la página, no el de la compilación.
const paginaInicial = JSON.parse(document.getElementById('app')?.dataset.page ?? '{}');
const appName = paginaInicial.props?.marca?.nombre || import.meta.env.VITE_APP_NAME || 'Mariplace';

createInertiaApp({
    // `SeoHead` ya incluye la marca en el título: no se repite.
    title: (title) => {
        if (!title) {
            return appName;
        }

        return title.includes(appName) ? title : `${title} - ${appName}`;
    },
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ).then((module) => {
            // Layout persistente por defecto según el árbol de páginas. Las páginas
            // que necesiten otro layout lo declaran con `defineOptions({ layout })`;
            // `layout: null` significa "sin layout" (p. ej. una pantalla completa), por
            // eso se comprueba con `in` y no con `??=`, que lo pisaría.
            const sinLayoutDeclarado = !('layout' in module.default);

            if (sinLayoutDeclarado && name.startsWith('Storefront/')) {
                module.default.layout = StorefrontLayout;
            } else if (sinLayoutDeclarado && name.startsWith('Admin/')) {
                module.default.layout = AdminLayout;
            }

            return module;
        }),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .directive('can', can)
            .mount(el);
    },
    progress: {
        color: '#D6337C',
    },
});
