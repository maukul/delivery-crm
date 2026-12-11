import type { Locale } from '../types';
import { translate } from './i18n';

/**
 * Moments are shown in this time zone, whatever the time zone of the browser.
 */
export const DISPLAY_TIME_ZONE = 'Europe/Kyiv';

/**
 * Shown instead of a missing value.
 */
export const DASH = '—';

const NO_BREAK_SPACE = '\u00A0';
const MINUS = '\u2212';

/**
 * Units of weight, size and volume, named in the interface texts under `ui.units`.
 */
export type Unit = 'kg' | 'g' | 'cm' | 'm' | 'm3' | 'kg/m3';

export type NumberOptions = {
    maxFractionDigits?: number;
    minFractionDigits?: number;
};

type Missing = null | undefined | '';

const separators: Record<Locale, { group: string; decimal: string }> = {
    uk: { group: NO_BREAK_SPACE, decimal: ',' },
    ru: { group: NO_BREAK_SPACE, decimal: ',' },
    en: { group: ',', decimal: '.' },
};

const dateOnly = /^(\d{4})-(\d{2})-(\d{2})$/;

const kyivParts = new Intl.DateTimeFormat('en-GB', {
    timeZone: DISPLAY_TIME_ZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

function isMissing(value: unknown): value is Missing {
    return value === null || value === undefined || (typeof value === 'string' && value.trim() === '');
}

/**
 * The value as a number, or null when it is not one.
 */
function toNumber(value: number | string): number | null {
    const number = typeof value === 'number' ? value : Number(value.trim());

    return Number.isFinite(number) ? number : null;
}

/**
 * Format with the separators of the interface language: a no-break space between digit groups
 * in Ukrainian and Russian, a comma in English, and the minus sign `\u2212` for negative numbers.
 */
function formatFinite(value: number, locale: Locale, { maxFractionDigits = 3, minFractionDigits = 0 }: NumberOptions): string {
    const parts = new Intl.NumberFormat('en-US', {
        maximumFractionDigits: Math.max(maxFractionDigits, minFractionDigits),
        minimumFractionDigits: minFractionDigits,
        useGrouping: 'always',
        // Zero is shown as a number without a sign, also when rounding makes it zero.
        signDisplay: 'negative',
    }).formatToParts(value);

    return parts
        .map((part) => {
            switch (part.type) {
                case 'group':
                    return separators[locale].group;
                case 'decimal':
                    return separators[locale].decimal;
                case 'minusSign':
                    return MINUS;
                default:
                    return part.value;
            }
        })
        .join('');
}

/**
 * A number such as `1 234,56` (uk, ru) or `1,234.56` (en); up to 3 fraction digits without trailing zeros.
 */
export function formatNumber(value: number | string | Missing, locale: Locale, options: NumberOptions = {}): string {
    if (isMissing(value)) {
        return DASH;
    }

    const number = toNumber(value);

    return number === null ? String(value) : formatFinite(number, locale, options);
}

/**
 * An amount with 2 fraction digits: `1 234,56 ₴` for hryvnias in Ukrainian and Russian, otherwise the currency code.
 */
export function formatMoney(value: number | string | Missing, currency: string, locale: Locale): string {
    if (isMissing(value)) {
        return DASH;
    }

    const number = toNumber(value);

    if (number === null) {
        return String(value);
    }

    const sign = currency === 'UAH' && locale !== 'en' ? '₴' : currency;

    return `${formatFinite(number, locale, { minFractionDigits: 2, maxFractionDigits: 2 })}${NO_BREAK_SPACE}${sign}`;
}

/**
 * A weight, size or volume such as `12,5 кг` or `0.125 m³`.
 */
export function formatMeasure(value: number | string | Missing, unit: Unit, locale: Locale, options: NumberOptions = {}): string {
    if (isMissing(value)) {
        return DASH;
    }

    const number = formatNumber(value, locale, options);

    return `${number}${NO_BREAK_SPACE}${translate(locale, `ui.units.${unit}`)}`;
}

/**
 * Day, month, year, hour and minute of a moment in Kyiv.
 */
function kyivDate(value: string | Date): Record<'day' | 'month' | 'year' | 'hour' | 'minute', string> | null {
    const moment = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(moment.getTime())) {
        return null;
    }

    const parts = Object.fromEntries(kyivParts.formatToParts(moment).map((part) => [part.type, part.value]));

    return { day: parts.day, month: parts.month, year: parts.year, hour: parts.hour, minute: parts.minute };
}

/**
 * A date as `03.12.2026` in every language. A date without time is shown as it is;
 * a moment is shown as its date in Kyiv.
 */
export function formatDate(value: string | Date | Missing): string {
    if (isMissing(value)) {
        return DASH;
    }

    const plain = typeof value === 'string' ? value.trim().match(dateOnly) : null;

    if (plain) {
        return `${plain[3]}.${plain[2]}.${plain[1]}`;
    }

    const date = kyivDate(value);

    return date === null ? String(value) : `${date.day}.${date.month}.${date.year}`;
}

/**
 * A moment as `03.12.2026 14:05` in Kyiv time, in every language.
 */
export function formatDateTime(value: string | Date | Missing): string {
    if (isMissing(value)) {
        return DASH;
    }

    const date = kyivDate(value);

    return date === null ? String(value) : `${date.day}.${date.month}.${date.year} ${date.hour}:${date.minute}`;
}

/**
 * The value as text, or a dash when it is missing; zero stays a number.
 */
export function orDash(value: string | number | Missing): string {
    return isMissing(value) ? DASH : String(value);
}
