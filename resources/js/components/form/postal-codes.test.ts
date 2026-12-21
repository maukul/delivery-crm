import { describe, expect, it } from 'vitest';
import { addPostalCode, markPrimary, normalizePrimary, removePostalCode, type PostalCodeRow } from './postal-codes';

function codes(rows: PostalCodeRow[]): string {
    return rows.map((row) => (row.primary ? `*${row.code}` : row.code)).join(' ');
}

describe('the primary postal code', () => {
    it('follows the example: add two, mark the second, remove it, remove all', () => {
        let rows: PostalCodeRow[] = [];

        rows = addPostalCode(rows, '07400');
        rows = addPostalCode(rows, '07401');
        expect(codes(rows)).toBe('*07400 07401');

        rows = markPrimary(rows, 1);
        expect(codes(rows)).toBe('07400 *07401');

        rows = removePostalCode(rows, 1);
        expect(codes(rows)).toBe('*07400');

        rows = removePostalCode(rows, 0);
        expect(rows).toEqual([]);
    });

    it('keeps the primary when another code is removed', () => {
        const rows = removePostalCode([{ code: '07400', primary: false }, { code: '07401', primary: true }, { code: '07402', primary: false }], 0);

        expect(codes(rows)).toBe('*07401 07402');
    });

    it('adds an empty code for the person to type', () => {
        expect(addPostalCode([{ code: '07400', primary: true }])).toEqual([
            { code: '07400', primary: true },
            { code: '', primary: false },
        ]);
    });

    it('leaves the codes unchanged when the index is out of range', () => {
        const rows: PostalCodeRow[] = [{ code: '07400', primary: true }];

        expect(markPrimary(rows, 3)).toEqual(rows);
        expect(removePostalCode(rows, -1)).toEqual(rows);
    });

    it('brings codes from the server to exactly one primary', () => {
        expect(codes(normalizePrimary([{ code: '07400', primary: false }, { code: '07401', primary: false }]))).toBe('*07400 07401');
        expect(codes(normalizePrimary([{ code: '07400', primary: true }, { code: '07401', primary: true }]))).toBe('*07400 07401');
        expect(normalizePrimary([])).toEqual([]);
    });

    it('does not change the rows it is given', () => {
        const rows: PostalCodeRow[] = [{ code: '07400', primary: true }, { code: '07401', primary: false }];

        markPrimary(rows, 1);
        removePostalCode(rows, 0);

        expect(codes(rows)).toBe('*07400 07401');
    });
});
