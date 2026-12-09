import { defineComponent, h, reactive } from 'vue';
import type { Locale } from '../../resources/js/types';

/**
 * Page props that stories read through usePage(). Globals in the toolbar update them.
 */
export const page = reactive({
    component: 'Story',
    url: '/admin',
    props: {
        app: { name: 'Delivery CRM', version: '1.0.0', localeUrl: '/admin/locale' },
        menu: [],
        breadcrumbs: [],
        locale: 'uk' as Locale,
        locales: ['uk', 'ru', 'en'] as Locale[],
    } as Record<string, unknown>,
});

export function usePage() {
    return page;
}

function noop(): void {}

type Listener = (event: { detail: Record<string, unknown> }) => void;

const listeners = new Map<string, Set<Listener>>();

/**
 * Fire a router event such as `start` or `finish`, for stories that show a visit in progress.
 */
export function emitRouterEvent(type: string, detail: Record<string, unknown> = {}): void {
    listeners.get(type)?.forEach((listener) => listener({ detail }));
}

export const router = {
    visit: noop,
    get: noop,
    post: noop,
    put: noop,
    patch: noop,
    delete: noop,
    reload: noop,
    cancelAll: noop,
    on: (type: string, listener: Listener): (() => void) => {
        const forType = listeners.get(type) ?? new Set<Listener>();

        forType.add(listener);
        listeners.set(type, forType);

        return () => forType.delete(listener);
    },
};

export const Head = defineComponent({
    name: 'Head',
    setup: () => () => null,
});

export const Link = defineComponent({
    name: 'Link',
    props: { href: { type: String, default: '#' } },
    setup: (props, { slots }) => () => h('a', { href: props.href }, slots.default?.()),
});

export function useForm<T extends Record<string, unknown>>(data: T) {
    return reactive({
        ...data,
        errors: {} as Record<string, string>,
        processing: false,
        isDirty: false,
        submit: noop,
        reset: noop,
        clearErrors: noop,
    });
}
