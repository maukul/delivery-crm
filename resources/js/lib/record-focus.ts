/**
 * Where focus goes after an action on a table row, such as a restore or a delete.
 *
 * The neighbours are taken before the action, while the row is still in place.
 */
export type RowActionFocus = {
    /**
     * The row the action was taken on.
     */
    row: string;
    next: string | null;
    prev: string | null;
    /**
     * Rows on the page after the action, in order.
     */
    rows: string[];
    /**
     * The page emptied by the action gave way to another one.
     */
    pageChanged: boolean;
};

/**
 * The same action in this row, or the page heading.
 */
export type RowActionFocusTarget = { row: string } | 'heading';

/**
 * A row still in place keeps focus (a refused action); otherwise focus moves to the next row,
 * then the previous one, then the first row of a page that took the place of an emptied one,
 * and to the heading when nothing is left to move to.
 */
export function focusAfterRowAction({ row, next, prev, rows, pageChanged }: RowActionFocus): RowActionFocusTarget {
    const candidates = [row, next, prev, pageChanged ? (rows[0] ?? null) : null];
    const target = candidates.find((id): id is string => id !== null && rows.includes(id));

    return target === undefined ? 'heading' : { row: target };
}
