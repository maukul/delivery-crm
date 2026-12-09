import { describe, expect, it } from 'vitest';
import { activeFilterCount, changeListQuery, readListQuery, toQueryParams } from './url-state';

describe('readListQuery', () => {
    it('reads the search, page, order and filters of an address', () => {
        expect(readListQuery('/admin/countries?search=ki%D1%97&page=2&sort=name&direction=desc&filter%5Bcode%5D=UA&filter[has_area]=1')).toEqual({
            search: 'kiї',
            page: 2,
            sort: 'name',
            direction: 'desc',
            filter: { code: 'UA', has_area: '1' },
        });
    });

    it('reads an address without a list state as the default list', () => {
        expect(readListQuery('https://crm.test/admin/countries')).toEqual({ search: '', page: 1, sort: null, direction: null, filter: {} });
    });

    it.each(['abc', '0', '-3', '2.5', ''])('reads page %j as the first page', (page) => {
        expect(readListQuery(`/admin/countries?page=${page}`).page).toBe(1);
    });

    it('ignores an unknown order direction', () => {
        expect(readListQuery('/admin/countries?sort=name&direction=sideways')).toMatchObject({ sort: 'name', direction: null });
    });
});

describe('changeListQuery', () => {
    const current = readListQuery('/admin/countries?search=kyiv&page=3&sort=name&direction=asc&filter[code]=UA');

    it('returns to the first page when the search changes', () => {
        expect(changeListQuery(current, { search: 'lviv' })).toMatchObject({ search: 'lviv', page: 1 });
    });

    it('returns to the first page when the filters change', () => {
        expect(changeListQuery(current, { filter: { code: 'PL' } })).toMatchObject({ filter: { code: 'PL' }, page: 1, search: 'kyiv' });
    });

    it('keeps the search, order and filters when the page changes', () => {
        expect(changeListQuery(current, { page: 4 })).toEqual({ ...current, page: 4 });
    });

    it('keeps the page when the search is set to the same text', () => {
        expect(changeListQuery(current, { search: 'kyiv' }).page).toBe(3);
    });

    it('keeps the page when the order changes', () => {
        expect(changeListQuery(current, { sort: 'area', direction: 'desc' })).toMatchObject({ sort: 'area', direction: 'desc', page: 3 });
    });
});

describe('toQueryParams', () => {
    it('writes only what differs from the default list', () => {
        expect(toQueryParams({ search: '', page: 1, sort: null, direction: null, filter: {} })).toEqual({});
    });

    it('writes the whole list state', () => {
        expect(toQueryParams({ search: 'kyiv', page: 2, sort: 'name', direction: 'asc', filter: { code: 'UA', empty: '' } })).toEqual({
            search: 'kyiv',
            page: '2',
            sort: 'name',
            direction: 'asc',
            'filter[code]': 'UA',
        });
    });

    it('reads back what it writes', () => {
        const query = { search: 'київ', page: 3, sort: 'area', direction: 'desc' as const, filter: { code: 'UA' } };

        expect(readListQuery(`/admin/countries?${new URLSearchParams(toQueryParams(query))}`)).toEqual(query);
    });
});

describe('activeFilterCount', () => {
    it('counts filled filters and leaves out the search', () => {
        expect(activeFilterCount({ search: 'kyiv', page: 1, sort: null, direction: null, filter: { code: 'UA', has_area: '1', region: '' } })).toBe(2);
    });
});
