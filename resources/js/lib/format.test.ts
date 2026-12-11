import { describe, expect, it } from 'vitest';
import { DASH, formatDate, formatDateTime, formatMeasure, formatMoney, formatNumber, orDash } from './format';

/**
 * Expected values are written with `_` for the no-break space and `-` for the minus sign.
 */
function shown(text: string): string {
    return text.replaceAll('_', '\u00A0').replaceAll('-', '\u2212');
}

describe('formatDateTime', () => {
    it.each([
        ['2026-12-03T12:05:00Z', '03.12.2026 14:05'],
        ['2026-07-03T11:05:00Z', '03.07.2026 14:05'],
        ['2026-12-03T23:30:00+00:00', '04.12.2026 01:30'],
        ['2026-03-29T00:59:59Z', '29.03.2026 02:59'],
        ['2026-03-29T01:00:00Z', '29.03.2026 04:00'],
    ])('shows %s in Kyiv time as %s', (moment, expected) => {
        expect(formatDateTime(moment)).toBe(expected);
    });

    it('accepts a date object', () => {
        expect(formatDateTime(new Date(Date.UTC(2026, 11, 3, 12, 5)))).toBe('03.12.2026 14:05');
    });

    it.each([null, undefined, '', '   '])('shows %j as a dash', (value) => {
        expect(formatDateTime(value)).toBe(DASH);
    });

    it('shows an unreadable value as it is', () => {
        expect(formatDateTime('not a date')).toBe('not a date');
    });
});

describe('formatDate', () => {
    it('shows a date without time as it is, in any time zone', () => {
        expect(formatDate('2026-12-03')).toBe('03.12.2026');
        expect(formatDate('2026-01-01')).toBe('01.01.2026');
    });

    it('shows the Kyiv date of a moment', () => {
        expect(formatDate('2026-12-03T23:30:00Z')).toBe('04.12.2026');
    });

    it.each([null, undefined, ''])('shows %j as a dash', (value) => {
        expect(formatDate(value)).toBe(DASH);
    });
});

describe('formatNumber', () => {
    it.each([
        ['uk', 1234.56, '1_234,56'],
        ['ru', 1234.56, '1_234,56'],
        ['en', 1234.56, '1,234.56'],
        ['uk', 1234567.5, '1_234_567,5'],
        ['en', -1234.5, '-1,234.5'],
        ['uk', -1234.5, '-1_234,5'],
        ['uk', 0, '0'],
        ['en', 0, '0'],
        ['uk', '12.500', '12,5'],
        ['uk', 0.12345, '0,123'],
        ['uk', 42, '42'],
    ] as const)('shows %s %j as %s', (locale, value, expected) => {
        expect(formatNumber(value, locale)).toBe(shown(expected));
    });

    it('shows negative zero and values rounded to zero without a sign', () => {
        expect(formatNumber(-0, 'uk')).toBe('0');
        expect(formatNumber(-0.0001, 'en')).toBe('0');
        expect(formatMoney(-0.001, 'UAH', 'uk')).toBe(shown('0,00_₴'));
    });

    it('takes the precision of the page', () => {
        expect(formatNumber(1.23456, 'en', { maxFractionDigits: 1 })).toBe('1.2');
        expect(formatNumber(2, 'uk', { minFractionDigits: 2 })).toBe('2,00');
    });

    it.each([null, undefined, ''])('shows %j as a dash', (value) => {
        expect(formatNumber(value, 'uk')).toBe(DASH);
    });

    it('shows an unreadable value as it is', () => {
        expect(formatNumber('abc', 'uk')).toBe('abc');
    });
});

describe('formatMoney', () => {
    it.each([
        ['uk', 1234.56, 'UAH', '1_234,56_₴'],
        ['ru', 1234.56, 'UAH', '1_234,56_₴'],
        ['en', 1234.56, 'UAH', '1,234.56_UAH'],
        ['uk', 1234.56, 'USD', '1_234,56_USD'],
        ['en', 1234.56, 'USD', '1,234.56_USD'],
        ['uk', -1234.5, 'UAH', '-1_234,50_₴'],
        ['en', -1234.5, 'UAH', '-1,234.50_UAH'],
        ['uk', 0, 'UAH', '0,00_₴'],
        ['en', '99.999', 'EUR', '100.00_EUR'],
    ] as const)('shows %s %j %s as %s', (locale, value, currency, expected) => {
        expect(formatMoney(value, currency, locale)).toBe(shown(expected));
    });

    it('shows a missing amount as a dash', () => {
        expect(formatMoney(null, 'UAH', 'uk')).toBe(DASH);
    });
});

describe('formatMeasure', () => {
    it.each([
        ['uk', 12.5, 'kg', '12,5_кг'],
        ['ru', 12.5, 'kg', '12,5_кг'],
        ['en', 12.5, 'kg', '12.5_kg'],
        ['uk', '12.500', 'kg', '12,5_кг'],
        ['en', '12.500', 'kg', '12.5_kg'],
        ['uk', 40, 'cm', '40_см'],
        ['en', 40, 'cm', '40_cm'],
        ['uk', 0.125, 'm3', '0,125_м³'],
        ['en', 0.125, 'm3', '0.125_m³'],
        ['uk', 1500, 'kg', '1_500_кг'],
        ['uk', 0, 'kg', '0_кг'],
        ['uk', 250, 'kg/m3', '250_кг/м³'],
        ['ru', 166.67, 'kg/m3', '166,67_кг/м³'],
        ['en', '250.00', 'kg/m3', '250_kg/m³'],
    ] as const)('shows %s %j %s as %s', (locale, value, unit, expected) => {
        expect(formatMeasure(value, unit, locale)).toBe(shown(expected));
    });

    it('shows a missing measure as a dash', () => {
        expect(formatMeasure(undefined, 'kg', 'en')).toBe(DASH);
    });
});

describe('orDash', () => {
    it.each([
        [null, DASH],
        [undefined, DASH],
        ['', DASH],
        [' ', DASH],
        ['ABC-1', 'ABC-1'],
        [0, '0'],
    ])('shows %j as %j', (value, expected) => {
        expect(orDash(value)).toBe(expected);
    });
});
