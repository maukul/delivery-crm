/**
 * The state of a list page that lives in its address, so reloading, sharing a link and «Back»
 * restore the same list.
 */
export type ListQuery = {
    search: string;
    page: number;
    sort: string | null;
    direction: 'asc' | 'desc' | null;
    filter: Record<string, string>;
};

const filterKey = /^filter\[([^\]]+)\]$/;

/**
 * Read the list state from an address; a page that is not a positive whole number is the first page.
 */
export function readListQuery(address: string | URL): ListQuery {
    const url = new URL(address, 'http://localhost');
    const params = url.searchParams;
    const page = params.get('page') ?? '';
    const direction = params.get('direction');
    const filter: Record<string, string> = {};

    params.forEach((value, key) => {
        const match = key.match(filterKey);

        if (match) {
            filter[match[1]] = value;
        }
    });

    return {
        search: params.get('search') ?? '',
        page: /^[1-9]\d*$/.test(page) ? Number(page) : 1,
        sort: params.get('sort') || null,
        direction: direction === 'asc' || direction === 'desc' ? direction : null,
        filter,
    };
}

/**
 * Apply a change to the list state. A new search or new filters return to the first page;
 * moving between pages or changing the order keeps everything else.
 */
export function changeListQuery(current: ListQuery, changes: Partial<ListQuery>): ListQuery {
    const next: ListQuery = { ...current, ...changes, filter: { ...(changes.filter ?? current.filter) } };

    const searchChanged = changes.search !== undefined && changes.search !== current.search;
    const filterChanged = changes.filter !== undefined && JSON.stringify(changes.filter) !== JSON.stringify(current.filter);

    if ((searchChanged || filterChanged) && changes.page === undefined) {
        next.page = 1;
    }

    return next;
}

/**
 * Query parameters for a visit: only what differs from the default list, so a plain list keeps a plain address.
 */
export function toQueryParams(query: ListQuery): Record<string, string> {
    const params: Record<string, string> = {};

    if (query.search !== '') {
        params.search = query.search;
    }

    if (query.page > 1) {
        params.page = String(query.page);
    }

    if (query.sort !== null && query.direction !== null) {
        params.sort = query.sort;
        params.direction = query.direction;
    }

    for (const [name, value] of Object.entries(query.filter)) {
        if (value !== '') {
            params[`filter[${name}]`] = value;
        }
    }

    return params;
}

/**
 * Filters with a value; the search by name is not counted.
 */
export function activeFilterCount(query: ListQuery): number {
    return Object.values(query.filter).filter((value) => value !== '').length;
}
