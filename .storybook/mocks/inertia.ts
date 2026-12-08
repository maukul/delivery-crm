import { defineComponent, h, reactive } from 'vue';
import type { Locale } from '../../resources/js/types';

/**
 * Page props that stories read through usePage(). Globals in the toolbar update them.
 */
export const page = reactive({
    component: 'Story',
    url: '/admin',
    props: {
        app: { version: '1.0.0' },
        locale: 'uk' as Locale,
        locales: ['uk', 'ru', 'en'] as Locale[],
    } as Record<string, unknown>,
});

export function usePage() {
    return page;
}

function noop(): void {}

export const router = {
    visit: noop,
    get: noop,
    post: noop,
    put: noop,
    patch: noop,
    delete: noop,
    reload: noop,
    cancelAll: noop,
    on: () => noop,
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
