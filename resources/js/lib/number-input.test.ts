import { describe, expect, it } from 'vitest';
import { formatNumberInput, parseNumberInput } from './number-input';

describe('parseNumberInput', () => {
    it.each([
        ['12,5', 12.5],
        ['12.5', 12.5],
        ['1 000', 1000],
        ['1\u00A0000', 1000],
        ['1\u202F000,25', 1000.25],
        ['  42  ', 42],
        ['-1', -1],
        ['\u22121,5', -1.5],
        ['+3', 3],
        ['0', 0],
        [',5', 0.5],
        ['7.', 7],
    ])('reads %j as %j', (text, expected) => {
        expect(parseNumberInput(text)).toBe(expected);
    });

    it.each(['', '   '])('reads %j as no value', (text) => {
        expect(parseNumberInput(text)).toBeNull();
    });

    it.each(['abc', '12,5 kg', '1,234.5', '1.2.3', '--1', '1e3', '-', ','])('rejects %j', (text) => {
        expect(parseNumberInput(text)).toBe('invalid');
    });
});

describe('formatNumberInput', () => {
    it.each([
        [12.5, 'uk', '12,5'],
        [12.5, 'ru', '12,5'],
        [12.5, 'en', '12.5'],
        [1000, 'uk', '1000'],
        [1000, 'en', '1000'],
        [0.12345, 'uk', '0,12345'],
        [-1, 'uk', '\u22121'],
        [0, 'en', '0'],
    ] as const)('shows %j in %s as %j', (value, locale, expected) => {
        expect(formatNumberInput(value, locale)).toBe(expected);
    });

    it('shows no value as an empty field', () => {
        expect(formatNumberInput(null, 'uk')).toBe('');
    });

    it.each(['uk', 'ru', 'en'] as const)('reads back what it shows in %s', (locale) => {
        expect(parseNumberInput(formatNumberInput(-1234567.25, locale))).toBe(-1234567.25);
    });
});
