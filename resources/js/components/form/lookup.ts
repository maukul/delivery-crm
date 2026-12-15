import { ref, watch, type Ref } from 'vue';

/**
 * A record to choose, as the server labels it.
 */
export type LookupItem = {
    id: number;
    label: string;
};

/**
 * A chosen value; `trashed` marks a saved value whose record went to the trash.
 */
export type LookupValue = LookupItem & {
    trashed?: boolean;
};

/**
 * Parents that narrow the suggestions, by query parameter; empty ones are left out.
 */
export type LookupConstraints = Record<string, number | string | null | undefined>;

export type LookupPage = {
    items: LookupItem[];
    hasMore: boolean;
};

/**
 * What the list under the field shows: a hint to type more, loading, nothing found, an error or the results.
 */
export type LookupStatus = 'short' | 'loading' | 'empty' | 'error' | 'results';

export type LookupFetcher = (url: string, signal: AbortSignal) => Promise<LookupPage>;

/**
 * Pause after the last keystroke before asking the server.
 */
export const LOOKUP_DEBOUNCE_MS = 250;

export type LookupOptions = {
    endpoint: string;
    constraints?: () => LookupConstraints;
    /**
     * Shorter terms do not ask the server; zero offers the first records without a term.
     */
    minLength?: number;
    fetcher?: LookupFetcher;
};

/**
 * Read a page of suggestions as JSON; any answer but success is an error.
 */
export const fetchLookupPage: LookupFetcher = async (url, signal) => {
    const response = await fetch(url, { signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

    if (!response.ok) {
        throw new Error(`Lookup failed with status ${response.status}`);
    }

    return (await response.json()) as LookupPage;
};

/**
 * The address of a page of suggestions for the term, with the parents that are set.
 */
export function lookupUrl(endpoint: string, term: string, page: number, constraints: LookupConstraints = {}): string {
    const params = new URLSearchParams();

    if (term !== '') {
        params.set('q', term);
    }

    if (page > 1) {
        params.set('page', String(page));
    }

    for (const [name, value] of Object.entries(constraints)) {
        if (value !== null && value !== undefined && value !== '') {
            params.set(name, String(value));
        }
    }

    const query = params.toString();

    return query === '' ? endpoint : `${endpoint}${endpoint.includes('?') ? '&' : '?'}${query}`;
}

/**
 * Suggestions for a choice field as the user types: waits for a pause, cancels the request it no
 * longer needs, loads further pages on demand and can repeat a failed request.
 */
export function createLookup(options: LookupOptions) {
    const minLength = options.minLength ?? 2;
    const fetcher = options.fetcher ?? fetchLookupPage;

    const status = ref<LookupStatus>('short');
    const items = ref<LookupItem[]>([]);
    const hasMore = ref(false);
    const loadingMore = ref(false);

    let term = '';
    let page = 0;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let controller: AbortController | undefined;

    function cancel(): void {
        clearTimeout(timer);
        timer = undefined;
        controller?.abort();
        controller = undefined;
    }

    async function load(nextPage: number): Promise<void> {
        controller?.abort();
        const current = new AbortController();
        controller = current;

        try {
            const result = await fetcher(lookupUrl(options.endpoint, term, nextPage, options.constraints?.() ?? {}), current.signal);

            if (current.signal.aborted) {
                return;
            }

            items.value = nextPage === 1 ? result.items : [...items.value, ...result.items];
            hasMore.value = result.hasMore;
            page = nextPage;
            status.value = items.value.length === 0 ? 'empty' : 'results';
        } catch {
            if (!current.signal.aborted) {
                status.value = 'error';
            }
        } finally {
            if (controller === current) {
                controller = undefined;
                loadingMore.value = false;
            }
        }
    }

    /**
     * Ask for the first page of the term after a pause; a short term only shows the hint.
     */
    function search(value: string): void {
        cancel();
        term = value.trim();
        items.value = [];
        hasMore.value = false;
        loadingMore.value = false;

        if (term.length < minLength) {
            status.value = 'short';

            return;
        }

        status.value = 'loading';
        timer = setTimeout(() => {
            timer = undefined;
            void load(1);
        }, LOOKUP_DEBOUNCE_MS);
    }

    /**
     * Append the next page, once at a time, when there is one.
     */
    function loadMore(): void {
        if (!hasMore.value || loadingMore.value || status.value !== 'results') {
            return;
        }

        loadingMore.value = true;
        void load(page + 1);
    }

    /**
     * Repeat the request that failed, at once.
     */
    function retry(): void {
        cancel();
        status.value = 'loading';
        void load(page + 1);
    }

    return { status, items, hasMore, loadingMore, search, loadMore, retry, cancel };
}

/**
 * Clear the value when any of its parents changes, so a district never stays chosen in another region.
 * A value set together with its parents, as when filters come back from the address, stays.
 */
export function clearOnConstraintChange(constraints: () => LookupConstraints, value: Ref<LookupValue | null>): void {
    watch([() => JSON.stringify(constraints()), value], ([key, current], [previousKey, previous]) => {
        if (key !== previousKey && current === previous) {
            value.value = null;
        }
    });
}

/**
 * The value of a lookup filter from the address, labelled by the server; null when the address has
 * none or the server did not label that very record.
 */
export function restoreLookupFilter(addressValue: string | undefined, labelled: LookupValue | null): LookupValue | null {
    if (addressValue === undefined || addressValue === '' || labelled === null) {
        return null;
    }

    return String(labelled.id) === addressValue ? labelled : null;
}

/**
 * The value of a lookup filter for the address.
 */
export function lookupFilterParam(value: LookupValue | null): string {
    return value === null ? '' : String(value.id);
}
