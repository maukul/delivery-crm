export type NavigationHistory = {
    /**
     * Note the page now shown. A replaced history entry stands in for the current page.
     */
    record: (url: string | URL, replace?: boolean) => void;
    /**
     * Path and query of the admin page before the current one; none on the first page.
     */
    previous: () => string | null;
};

const ADMIN_PATH = /^\/admin(\/|$)/;

/**
 * The admin page the staff member came from, for «Cancel» on a form.
 *
 * Only pages of this tab count, so neither the browser history nor the referrer is used.
 */
export function createNavigationHistory(): NavigationHistory {
    let current: string | null = null;
    let before: string | null = null;

    function record(url: string | URL, replace = false): void {
        const parsed = new URL(url, 'http://localhost');
        const address = `${parsed.pathname}${parsed.search}`;

        if (address === current) {
            return;
        }

        if (!replace) {
            before = current;
        }

        current = address;
    }

    function previous(): string | null {
        return before !== null && ADMIN_PATH.test(before) ? before : null;
    }

    return { record, previous };
}

/**
 * The history of the admin pages in this tab.
 */
export const navigationHistory = createNavigationHistory();
