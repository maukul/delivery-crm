import { createInertiaApp } from '@inertiajs/vue3';
import { TooltipProvider } from 'reka-ui';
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
    // Pages set the whole tab title themselves: the product name comes from the server.
    title: (title) => title,
    resolve: async (name) => {
        const page = pages[`./pages/${name}.vue`] ?? fixturePages[`../../tests/Fixtures/js/pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page();
    },
    setup({ el, App, props, plugin }) {
        // One tooltip provider for the whole app: tooltips open after 300 ms, and right away when moving between them.
        createApp({ render: () => h(TooltipProvider, { delayDuration: 300 }, () => h(App, props)) })
            .use(plugin)
            .mount(el);
    },
});
