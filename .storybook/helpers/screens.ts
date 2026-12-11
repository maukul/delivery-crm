import { computed, onBeforeUnmount, watch, type ComputedRef } from 'vue';
import { toasts, type ToastMessage } from '../../resources/js/lib/toasts';
import type { Locale } from '../../resources/js/types';
import { page } from '../mocks/inertia';

/**
 * The two widths screens are reviewed at: a desktop and a tablet.
 */
export const screenViewports = {
    viewport: {
        options: {
            wide: { name: '1440 px', styles: { width: '1440px', height: '900px' }, type: 'desktop' },
            narrow: { name: '768 px', styles: { width: '768px', height: '1024px' }, type: 'tablet' },
        },
    },
};

export const wide = { viewport: { value: 'wide', isRotated: false } };

export const narrow = { viewport: { value: 'narrow', isRotated: false } };

/**
 * Sample data in the language picked in the toolbar.
 */
export function localized<T>(values: Record<Locale, T>): ComputedRef<T> {
    return computed(() => values[page.props.locale as Locale]);
}

/**
 * Open the menu that covers the content on narrow screens.
 */
export function openNarrowMenu({ canvasElement }: { canvasElement: HTMLElement }): void {
    canvasElement.ownerDocument.querySelector<HTMLElement>('[aria-controls="main-menu"]')?.click();
}

/**
 * Show messages in the toast region of the admin frame, in the language picked in the toolbar,
 * and keep them on screen until the story closes.
 *
 * The frame always shows the shared queue, so while the story is open its `resume` does
 * nothing: neither pointing away from a message nor moving focus out of it starts the
 * countdown. Only one such story may be open at a time, which holds while screens have no
 * docs pages.
 */
export function useFrameToasts(messages: () => ToastMessage[]): void {
    const resume = toasts.resume;

    toasts.resume = () => {};

    watch(
        messages,
        (current) => {
            toasts.clear();
            current.forEach((message) => toasts.pause(toasts.push(message), 'hover'));
        },
        { immediate: true },
    );

    onBeforeUnmount(() => {
        toasts.clear();
        toasts.resume = resume;
    });
}
