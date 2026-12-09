import type { Locale } from '../types';

/**
 * Spaces people type or paste between digit groups: space, no-break space and narrow no-break space.
 */
const groupSpaces = /[ \u00A0\u202F]/g;

/**
 * An optional sign, digits and one comma or point before the fraction.
 */
const numberText = /^([+\-\u2212])?(\d+(?:[.,]\d*)?|[.,]\d+)$/;

/**
 * Read a number typed into a field. Both the comma and the point separate the fraction in every
 * language, and spaces between digit groups are ignored.
 *
 * @returns the number, `null` for an empty field, or `'invalid'` when the text is not a number
 */
export function parseNumberInput(text: string): number | null | 'invalid' {
    const compact = text.replace(groupSpaces, '');

    if (compact === '') {
        return null;
    }

    const match = compact.match(numberText);

    if (!match) {
        return 'invalid';
    }

    const magnitude = Number(match[2].replace(',', '.'));

    return match[1] === '-' || match[1] === '\u2212' ? -magnitude : magnitude;
}

/**
 * Show a number in a field after it loses focus, with the fraction separator of the language
 * and without digit groups, so that the text reads back as the same number.
 */
export function formatNumberInput(value: number | null, locale: Locale): string {
    if (value === null) {
        return '';
    }

    const text = new Intl.NumberFormat('en-US', { maximumFractionDigits: 20, useGrouping: false })
        .format(Math.abs(value))
        .replace('.', locale === 'en' ? '.' : ',');

    return value < 0 ? `\u2212${text}` : text;
}
