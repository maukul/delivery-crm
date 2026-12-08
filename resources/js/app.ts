import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';

type PageModules = Record<string, () => Promise<DefineComponent>>;

const pages = import.meta.glob<DefineComponent>('./pages/**/*.vue');

/**
 * Pages that exist only for browser tests. The regular build drops them.
 */
const fixturePages: PageModules =
    import.meta.env.VITE_FIXTURE_PAGES === 'true'
        ? import.meta.glob<DefineComponent>('../../tests/Fixtures/js/pages/**/*.vue')
        : {};

createInertiaApp({
    title: (title) => (title ? `${title} — ${import.meta.env.VITE_APP_NAME}` : import.meta.env.VITE_APP_NAME),
    resolve: async (name) => {
        const page = pages[`./pages/${name}.vue`] ?? fixturePages[`../../tests/Fixtures/js/pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page();
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
});
