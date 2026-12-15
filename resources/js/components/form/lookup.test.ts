import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick, ref } from 'vue';
import { clearOnConstraintChange, createLookup, LOOKUP_DEBOUNCE_MS, lookupFilterParam, lookupUrl, restoreLookupFilter, type LookupFetcher, type LookupPage, type LookupValue } from './lookup';

type Call = { url: string; signal: AbortSignal; resolve: (page: LookupPage) => void; reject: (error: Error) => void };

/**
 * A fetcher that answers only when the test says so.
 */
function manualFetcher() {
    const calls: Call[] = [];
    const fetcher: LookupFetcher = (url, signal) =>
        new Promise<LookupPage>((resolve, reject) => {
            calls.push({ url, signal, resolve, reject });
        });

    return { calls, fetcher };
}

function page(ids: number[], hasMore = false): LookupPage {
    return { items: ids.map((id) => ({ id, label: `Пункт ${id}` })), hasMore };
}

async function settle(): Promise<void> {
    await Promise.resolve();
    await Promise.resolve();
}

describe('lookupUrl', () => {
    it('adds the term, the page and the parents that are set', () => {
        expect(lookupUrl('/admin/geo/lookup/settlements', 'бров', 2, { country: 1, region: null, district: '' })).toBe(
            '/admin/geo/lookup/settlements?q=%D0%B1%D1%80%D0%BE%D0%B2&page=2&country=1',
        );
    });

    it('leaves a bare address for the first page without a term', () => {
        expect(lookupUrl('/admin/geo/lookup/countries', '', 1)).toBe('/admin/geo/lookup/countries');
    });
});

describe('createLookup', () => {
    beforeEach(() => {
        vi.useFakeTimers();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('does not ask the server for fewer than two characters', () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher });

        lookup.search(' б ');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS * 2);

        expect(calls).toHaveLength(0);
        expect(lookup.status.value).toBe('short');
    });

    it('asks for the first records without a term when no minimum is set', () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher, minLength: 0 });

        lookup.search('');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS);

        expect(calls.map((call) => call.url)).toEqual(['/lookup']);
    });

    it('waits for a pause in typing before asking', () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher });

        lookup.search('бр');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS - 1);
        lookup.search('бро');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS - 1);

        expect(calls).toHaveLength(0);
        expect(lookup.status.value).toBe('loading');

        vi.advanceTimersByTime(1);

        expect(calls.map((call) => call.url)).toEqual(['/lookup?q=%D0%B1%D1%80%D0%BE']);
    });

    it('cancels the request for an older term and ignores its answer', async () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher });

        lookup.search('бр');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS);
        lookup.search('бро');

        expect(calls[0].signal.aborted).toBe(true);

        calls[0].resolve(page([1]));
        await settle();

        expect(lookup.items.value).toEqual([]);

        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS);
        calls[1].resolve(page([2]));
        await settle();

        expect(lookup.items.value.map((item) => item.id)).toEqual([2]);
        expect(lookup.status.value).toBe('results');
    });

    it('appends the next page while there is one', async () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher, constraints: () => ({ region: 5 }) });

        lookup.search('ка');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS);
        calls[0].resolve(page([1, 2], true));
        await settle();

        lookup.loadMore();
        lookup.loadMore();

        expect(calls.map((call) => call.url)).toEqual(['/lookup?q=%D0%BA%D0%B0&region=5', '/lookup?q=%D0%BA%D0%B0&page=2&region=5']);

        calls[1].resolve(page([3]));
        await settle();
        lookup.loadMore();

        expect(lookup.items.value.map((item) => item.id)).toEqual([1, 2, 3]);
        expect(lookup.hasMore.value).toBe(false);
        expect(calls).toHaveLength(2);
    });

    it('says when nothing is found', async () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher });

        lookup.search('ззз');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS);
        calls[0].resolve(page([]));
        await settle();

        expect(lookup.status.value).toBe('empty');
    });

    it('shows an error and repeats the request on retry', async () => {
        const { calls, fetcher } = manualFetcher();
        const lookup = createLookup({ endpoint: '/lookup', fetcher });

        lookup.search('бров');
        vi.advanceTimersByTime(LOOKUP_DEBOUNCE_MS);
        calls[0].reject(new Error('offline'));
        await settle();

        expect(lookup.status.value).toBe('error');

        lookup.retry();

        expect(calls).toHaveLength(2);
        expect(calls[1].url).toBe(calls[0].url);

        calls[1].resolve(page([7]));
        await settle();

        expect(lookup.status.value).toBe('results');
    });
});

describe('clearOnConstraintChange', () => {
    it('clears the value when a parent changes and keeps it otherwise', async () => {
        const region = ref<number | null>(1);
        const value = ref<LookupValue | null>({ id: 9, label: 'Бориспільський (Київська)' });

        clearOnConstraintChange(() => ({ region: region.value }), value);
        await nextTick();

        expect(value.value).not.toBeNull();

        region.value = 2;
        await nextTick();

        expect(value.value).toBeNull();
    });

    it('keeps a value set together with its parents', async () => {
        const region = ref<number | null>(null);
        const value = ref<LookupValue | null>(null);

        clearOnConstraintChange(() => ({ region: region.value }), value);

        region.value = 1;
        value.value = { id: 9, label: 'Бориспільський (Київська)' };
        await nextTick();

        expect(value.value).toEqual({ id: 9, label: 'Бориспільський (Київська)' });
    });
});

describe('lookup filters', () => {
    const kyiv: LookupValue = { id: 5, label: 'Київська' };

    it('restores the value the server labelled for the address', () => {
        expect(restoreLookupFilter('5', kyiv)).toBe(kyiv);
    });

    it('restores nothing without a value in the address or a matching label', () => {
        expect(restoreLookupFilter(undefined, kyiv)).toBeNull();
        expect(restoreLookupFilter('', kyiv)).toBeNull();
        expect(restoreLookupFilter('6', kyiv)).toBeNull();
        expect(restoreLookupFilter('5', null)).toBeNull();
    });

    it('writes the id for the address', () => {
        expect(lookupFilterParam(kyiv)).toBe('5');
        expect(lookupFilterParam(null)).toBe('');
    });
});
