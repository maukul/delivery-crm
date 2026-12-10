import { describe, expect, it } from 'vitest';
import { focusAfterRowAction } from './record-focus';

const neighbours = { row: 'B', next: 'C', prev: 'A' };

describe('focusAfterRowAction', () => {
    it('stays on the row when it is still on the page', () => {
        expect(focusAfterRowAction({ ...neighbours, rows: ['A', 'B', 'C'], pageChanged: false })).toEqual({ row: 'B' });
    });

    it('moves to the next row when the row is gone', () => {
        expect(focusAfterRowAction({ ...neighbours, rows: ['A', 'C'], pageChanged: false })).toEqual({ row: 'C' });
    });

    it('moves to the previous row when the row was the last one', () => {
        expect(focusAfterRowAction({ row: 'C', next: null, prev: 'A', rows: ['A'], pageChanged: false })).toEqual({ row: 'A' });
    });

    it('moves to the previous row when the next one is gone too', () => {
        expect(focusAfterRowAction({ ...neighbours, rows: ['A'], pageChanged: false })).toEqual({ row: 'A' });
    });

    it('moves to the first row when an emptied page gave way to the previous one', () => {
        expect(focusAfterRowAction({ row: 'Z', next: null, prev: null, rows: ['X', 'Y'], pageChanged: true })).toEqual({ row: 'X' });
    });

    it('moves to the heading when no rows are left', () => {
        expect(focusAfterRowAction({ row: 'A', next: null, prev: null, rows: [], pageChanged: false })).toBe('heading');
    });

    it('moves to the heading when the neighbours are gone and the page is the same', () => {
        expect(focusAfterRowAction({ ...neighbours, rows: ['D'], pageChanged: false })).toBe('heading');
    });
});
