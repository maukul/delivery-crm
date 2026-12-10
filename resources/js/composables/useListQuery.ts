import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, type ComputedRef, type Ref } from 'vue';
import { changeListQuery, readListQuery, toQueryParams, type ListQuery } from '../lib/url-state';

export type ListQueryState = {
    /**
     * Search, page, order and filters as the address has them.
     */
    listQuery: ComputedRef<ListQuery>;
    /**
     * The text in the search field; it may run ahead of the address while the staff member types.
     */
    searchText: Ref<string>;
    /**
     * A newer list is on its way.
     */
    loading: Ref<boolean>;
    /**
     * Show the list with these changes. A new search replaces the history entry, so «Back» skips
     * every letter typed; pages, order and filters add one.
     */
    visit: (changes: Partial<ListQuery>, replace?: boolean) => void;
};

/**
 * The state of a list page kept in the address, so reloading, a link and «Back» show the same list.
 *
 * Only the props named in `only` are asked for again. A newer visit cancels an older one, so an
 * older answer never replaces a newer list.
 */
export function useListQuery(only: string[]): ListQueryState {
    const page = usePage();

    const listQuery = computed<ListQuery>(() => readListQuery(page.url));

    const searchText = ref<string>(listQuery.value.search);
    const loading = ref<boolean>(false);

    /**
     * The search this page asked for last. Its answer leaves the field alone, so typing that went on
     * meanwhile is kept; any other search in the address, after «Back» or «Forward», fills the field.
     */
    let requestedSearch = listQuery.value.search;

    watch(
        () => listQuery.value.search,
        (search) => {
            if (search !== requestedSearch) {
                requestedSearch = search;
                searchText.value = search;
            }
        },
    );

    /**
     * The visit in progress; a newer one replaces it.
     */
    let latestVisit = 0;

    function visit(changes: Partial<ListQuery>, replace = false): void {
        const next = changeListQuery(listQuery.value, changes);
        const visitNumber = ++latestVisit;

        requestedSearch = next.search;

        router.get(window.location.pathname, toQueryParams(next), {
            only,
            preserveState: true,
            preserveScroll: true,
            replace,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                if (visitNumber === latestVisit) {
                    loading.value = false;
                }
            },
        });
    }

    return { listQuery, searchText, loading, visit };
}
