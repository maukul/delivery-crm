import { createInertiaApp, router } from '@inertiajs/vue3';
import { TooltipProvider } from 'reka-ui';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import AdminLayout from './components/shell/AdminLayout.vue';
import { translate } from './lib/i18n';
import { navigationHistory } from './lib/navigation-history';
import { toasts } from './lib/toasts';
import { unsavedGuard } from './lib/unsaved-guard';
import type { Locale } from './types';

type PageModules = Record<string, () => Promise<DefineComponent>>;

const pages = import.meta.glob<DefineComponent>('./pages/**/*.vue');

/**
 * Pages that exist only for browser tests. The regular build drops them.
 */
const fixturePages: PageModules =
    import.meta.env.VITE_FIXTURE_PAGES === 'true'
        ? import.meta.glob<DefineComponent>('../../tests/Fixtures/js/pages/**/*.vue')
        : {};

// Browser tests can hold back chosen requests; the regular build drops this.
if (import.meta.env.VITE_FIXTURE_PAGES === 'true') {
    void import('../../tests/Fixtures/js/testing/delay-interceptor');
}

// Toasts of the server arrive as flash data: with the first page and after every action.
router.on('flash', (event) => {
    event.detail.flash.toasts?.forEach((toast) => toasts.push(toast));
});

// The server sets the document language on a full load only; a visit after a language change updates it here.
// A language change returns to the same address, which is a success without a navigation.
router.on('success', (event) => {
    const locale = (event.detail.page.props as { locale?: unknown }).locale;

    if (typeof locale === 'string') {
        document.documentElement.lang = locale;
    }
});

/**
 * The interface language: the document language, which follows every visit.
 */
function currentLocale(): Locale {
    const locale = document.documentElement.lang;

    return locale === 'ru' || locale === 'en' ? locale : 'uk';
}

// «Cancel» on a form returns to the admin page the staff member came from. A visit that replaces the
// history entry, such as a search while typing, stands in for the current page.
let replacingEntry = false;

router.on('start', (event) => {
    replacingEntry = event.detail.visit.replace;
});

router.on('navigate', (event) => {
    navigationHistory.record(event.detail.page.url, replacingEntry);
    replacingEntry = false;
});

// A form with unsaved changes asks before the page is left by a visit: a menu item, a link, «Cancel».
// After «Close without saving» the guard forgets the form and the same visit runs again.
/**
 * Whether «Close without saving?» is open. Attempts to leave meanwhile are held off, so only the
 * first one runs after the answer: a second «Back» does not go back twice.
 */
let askingToLeave = false;

function leaveAfterConfirmation(leave: () => void): void {
    if (askingToLeave) {
        return;
    }

    askingToLeave = true;

    void unsavedGuard.confirmLeave().then((discard) => {
        askingToLeave = false;

        if (discard) {
            leave();
        }
    });
}

router.on('before', (event) => {
    const { visit } = event.detail;

    if (!unsavedGuard.shouldAsk({ method: visit.method, url: visit.url }, window.location.href)) {
        return;
    }

    event.preventDefault();

    leaveAfterConfirmation(() =>
        router.visit(visit.url, {
            method: visit.method,
            data: visit.data,
            replace: visit.replace,
            preserveScroll: visit.preserveScroll,
            preserveState: visit.preserveState,
            only: visit.only,
            except: visit.except,
            headers: visit.headers,
        }),
    );
});

// «Back» and «Forward» change the page without a visit. This listener runs before the one of the
// client, so with unsaved changes it stops the change, puts the current page back into the history
// and asks; after «Close without saving» it goes back for real.
let shownState: unknown = null;
let shownUrl = window.location.href;

router.on('navigate', () => {
    shownState = window.history.state;
    shownUrl = window.location.href;
});

window.addEventListener(
    'popstate',
    (event) => {
        if (!unsavedGuard.hasUnsavedChanges()) {
            return;
        }

        event.stopImmediatePropagation();
        window.history.pushState(shownState, '', shownUrl);

        leaveAfterConfirmation(() => window.history.back());
    },
    { capture: true },
);

// Closing or reloading the tab with unsaved changes gets the browser's own warning.
window.addEventListener('beforeunload', (event) => {
    if (unsavedGuard.hasUnsavedChanges()) {
        event.preventDefault();
    }
});

// Fallbacks for visits without their own handler. A form or a dialog shows its own message first.
// An expired session keeps the page as it is: the next GET renews the protection, so trying again works.
router.on('httpException', (event) => {
    if (event.detail.response.status === 419) {
        event.preventDefault();
        toasts.push({ tone: 'error', message: translate(currentLocale(), 'ui.errors.sessionExpired') });
    }
});

// Without preventDefault() the client rejects the visit with an unhandled error.
router.on('networkError', (event) => {
    event.preventDefault();
    toasts.push({ tone: 'error', message: translate(currentLocale(), 'ui.errors.network') });
});

createInertiaApp({
    // Pages set the whole tab title themselves: the product name comes from the server.
    title: (title) => title,
    // The shell stays mounted between visits, so the menu keeps its scroll and state.
    layout: (name) => (name === 'Admin/Error' ? null : AdminLayout),
    // The shell shows its own progress bar on the design tokens.
    progress: false,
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
