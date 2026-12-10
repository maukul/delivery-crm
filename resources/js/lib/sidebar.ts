import { onBeforeUnmount, ref, type Ref } from 'vue';

/**
 * Key in local storage for the menu state. The boot script in the page head reads it too.
 */
export const SIDEBAR_STORAGE_KEY = 'dcrm.sidebar';

/**
 * From this width the menu stands next to the content and may be collapsed to icons.
 */
export const WIDE_SCREEN_QUERY = '(min-width: 1280px)';

function readCollapsed(): boolean {
    try {
        return window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === 'collapsed';
    } catch {
        return false;
    }
}

/**
 * Whether the staff member collapsed the menu to icons. The choice holds on every page and visit.
 */
export const sidebarCollapsed = ref(readCollapsed());

export function setSidebarCollapsed(collapsed: boolean): void {
    const value = collapsed ? 'collapsed' : 'expanded';

    sidebarCollapsed.value = collapsed;
    document.documentElement.dataset.sidebar = value;

    try {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, value);
    } catch {
        // Without storage the choice lasts until the page reloads.
    }
}

/**
 * Whether the screen is wide enough for the menu next to the content, kept up to date.
 */
export function useWideScreen(): Ref<boolean> {
    const query = window.matchMedia(WIDE_SCREEN_QUERY);
    const isWide = ref(query.matches);
    const update = (event: MediaQueryListEvent): void => {
        isWide.value = event.matches;
    };

    query.addEventListener('change', update);
    onBeforeUnmount(() => query.removeEventListener('change', update));

    return isWide;
}
