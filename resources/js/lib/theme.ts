/**
 * The theme a person picked. `system` follows the operating system.
 */
export type ThemeChoice = 'light' | 'dark' | 'system';

export const THEME_KEY = 'dcrm.theme';

type ThemeStorage = Pick<Storage, 'getItem' | 'setItem' | 'removeItem'>;
type ThemeRoot = Pick<HTMLElement, 'setAttribute' | 'removeAttribute'>;

/**
 * Read the saved choice. Anything other than `light` or `dark` means the system theme.
 *
 * The inline script in the page head repeats this logic, so the theme is set before the first paint.
 */
export function readThemeChoice(storage: ThemeStorage = window.localStorage): ThemeChoice {
    try {
        const saved = storage.getItem(THEME_KEY);

        return saved === 'light' || saved === 'dark' ? saved : 'system';
    } catch {
        return 'system';
    }
}

export function saveThemeChoice(choice: ThemeChoice, storage: ThemeStorage = window.localStorage): void {
    try {
        if (choice === 'system') {
            storage.removeItem(THEME_KEY);
        } else {
            storage.setItem(THEME_KEY, choice);
        }
    } catch {
        // Private mode may block storage: the choice then lasts until reload.
    }
}

/**
 * Without `data-theme` the stylesheet follows `prefers-color-scheme`.
 */
export function applyTheme(choice: ThemeChoice, root: ThemeRoot = document.documentElement): void {
    if (choice === 'system') {
        root.removeAttribute('data-theme');
    } else {
        root.setAttribute('data-theme', choice);
    }
}
