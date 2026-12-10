/**
 * A visit as the guard sees it.
 */
export type GuardedVisit = {
    /**
     * The request method in lower case; only a GET leaves the page.
     */
    method: string;
    url: string | URL;
    /**
     * `false` for a visit the staff member already confirmed, such as a language change that asked first.
     */
    guard?: boolean;
};

export type UnsavedGuard = {
    /**
     * Watch a form; one form at a time. Returns a function that stops watching it.
     */
    register: (isDirty: () => boolean) => () => void;
    hasUnsavedChanges: () => boolean;
    /**
     * Whether leaving by this visit needs the «Close without saving?» question: a GET to another
     * address while a form has unsaved changes. The form's own requests that change data, a reload
     * of the same address and confirmed visits go on.
     */
    shouldAsk: (visit: GuardedVisit, currentUrl: string | URL) => boolean;
    /**
     * Set how to ask: resolves to `true` when the staff member discards the changes.
     */
    setAsker: (ask: () => Promise<boolean>) => void;
    /**
     * Ask about unsaved changes, if there are any. Resolves to `true` when the page may be left;
     * the form is then forgotten, so leaving does not ask again.
     */
    confirmLeave: () => Promise<boolean>;
};

/**
 * Tracks the form with unsaved changes and decides when leaving the page has to ask first.
 */
export function createUnsavedGuard(): UnsavedGuard {
    let isDirty: (() => boolean) | null = null;
    let ask: () => Promise<boolean> = async () => true;
    let pending: Promise<boolean> | null = null;

    function hasUnsavedChanges(): boolean {
        return isDirty?.() ?? false;
    }

    function register(check: () => boolean): () => void {
        isDirty = check;

        return () => {
            if (isDirty === check) {
                isDirty = null;
            }
        };
    }

    function shouldAsk(visit: GuardedVisit, currentUrl: string | URL): boolean {
        if (visit.method !== 'get' || visit.guard === false || !hasUnsavedChanges()) {
            return false;
        }

        const target = new URL(visit.url, 'http://localhost');
        const current = new URL(currentUrl, 'http://localhost');

        return target.pathname !== current.pathname || target.search !== current.search;
    }

    function confirmLeave(): Promise<boolean> {
        if (!hasUnsavedChanges()) {
            return Promise.resolve(true);
        }

        pending ??= ask().then((discard) => {
            pending = null;

            if (discard) {
                isDirty = null;
            }

            return discard;
        });

        return pending;
    }

    return {
        register,
        hasUnsavedChanges,
        shouldAsk,
        setAsker: (asker) => {
            ask = asker;
        },
        confirmLeave,
    };
}

/**
 * The guard of the admin pages.
 */
export const unsavedGuard = createUnsavedGuard();
