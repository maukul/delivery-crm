/**
 * A postal code of a settlement as its form edits it.
 */
export type PostalCodeRow = {
    code: string;
    primary: boolean;
};

/**
 * Exactly one primary code when there are codes: the first marked one, otherwise the first code.
 * The server applies the same rule; the form follows it so the person sees the result before saving.
 */
export function normalizePrimary(rows: PostalCodeRow[]): PostalCodeRow[] {
    const primaryIndex = Math.max(
        rows.findIndex((row) => row.primary),
        0,
    );

    return rows.map((row, index) => ({ ...row, primary: index === primaryIndex }));
}

/**
 * Add a code at the end; the first code becomes primary.
 */
export function addPostalCode(rows: PostalCodeRow[], code = ''): PostalCodeRow[] {
    return [...rows, { code, primary: rows.length === 0 }];
}

/**
 * Make the code at the index the only primary one.
 */
export function markPrimary(rows: PostalCodeRow[], index: number): PostalCodeRow[] {
    if (index < 0 || index >= rows.length) {
        return rows;
    }

    return rows.map((row, position) => ({ ...row, primary: position === index }));
}

/**
 * Remove the code at the index. When it was the primary one, the first code that stays takes over.
 */
export function removePostalCode(rows: PostalCodeRow[], index: number): PostalCodeRow[] {
    if (index < 0 || index >= rows.length) {
        return rows;
    }

    return normalizePrimary(rows.filter((_, position) => position !== index));
}
