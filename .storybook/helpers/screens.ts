import { computed, type ComputedRef } from 'vue';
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
