/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Arranca la aplicación Inertia con Vue y los componentes globales.
 */

import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import VueKonva from 'vue-konva';
import ToastStack from './Components/ToastStack.vue';
import ScrollProgress from './Components/ScrollProgress.vue';
import BackToTop from './Components/BackToTop.vue';
import CommandPalette from './Components/CommandPalette.vue';
import Reveal from './directives/reveal';

const pages = import.meta.glob(['./Pages/*.vue', './Pages/**/*.vue']);

createInertiaApp({
    resolve: (name) => {
        const page = pages[`./Pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page();
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({
            render: () => h('div', { class: 'contents' }, [h(App, props), h(ToastStack), h(ScrollProgress), h(BackToTop), h(CommandPalette)]),
        });

        app.directive('reveal', Reveal);
        app.use(plugin);
        app.use(VueKonva);
        app.mount(el);
    },
});
