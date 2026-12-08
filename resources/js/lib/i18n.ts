import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import en from '../../../lang/ui/en.json';
import ru from '../../../lang/ui/ru.json';
import uk from '../../../lang/ui/uk.json';
import type { Locale, SharedProps } from '../types';

/**
 * Nested texts, read by dotted keys.
 */
export type Dictionary = { [key: string]: string | Dictionary };

export type Replacements = Record<string, string | number>;

/**
 * All three dictionaries are bundled, so a language switch never shows raw keys.
 */
const interfaceTexts: Record<Locale, Dictionary> = {
    uk: { ui: uk },
    ru: { ui: ru },
    en: { ui: en },
};

function lookup(dictionary: Dictionary, key: string): string | undefined {
    let node: string | Dictionary | undefined = dictionary;

    for (const segment of key.split('.')) {
        if (node === undefined || typeof node === 'string') {
            return undefined;
        }

        node = node[segment];
    }

    return typeof node === 'string' ? node : undefined;
}

function capitalize(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

/**
 * Replace `:name`, `:Name` and `:NAME` in one pass, longest first, like
 * Laravel's `strtr`, so placeholders inside the values stay as they are.
 */
function replace(text: string, replacements: Replacements): string {
    const values = new Map<string, string>();

    for (const [name, raw] of Object.entries(replacements)) {
        const value = String(raw);

        values.set(`:${capitalize(name)}`, capitalize(value));
        values.set(`:${name.toUpperCase()}`, value.toUpperCase());
        values.set(`:${name}`, value);
    }

    if (values.size === 0) {
        return text;
    }

    const pattern = [...values.keys()]
        .sort((a, b) => b.length - a.length)
        .map((placeholder) => placeholder.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
        .join('|');

    return text.replace(new RegExp(pattern, 'g'), (placeholder) => values.get(placeholder) ?? placeholder);
}

/**
 * Get the text for the key, or the key itself when the text is missing.
 */
export function translate(
    locale: Locale,
    key: string,
    replacements: Replacements = {},
    dictionaries: Record<Locale, Dictionary> = interfaceTexts,
): string {
    const text = lookup(dictionaries[locale], key);

    if (text === undefined) {
        console.error(`Missing interface text [${key}] for locale [${locale}].`);

        return key;
    }

    return replace(text, replacements);
}

const explicitCondition = /^\s*(\{\s*(-?\d+(?:\.\d+)?)\s*\}|\[\s*(-?\d+|\*)\s*,\s*(-?\d+|\*)\s*\])\s*/;

function matchesCondition(segment: string, count: number): boolean | null {
    const match = segment.match(explicitCondition);

    if (!match) {
        return null;
    }

    if (match[2] !== undefined) {
        return Number(match[2]) === count;
    }

    const from = match[3] === '*' ? -Infinity : Number(match[3]);
    const to = match[4] === '*' ? Infinity : Number(match[4]);

    return count >= from && count <= to;
}

const pluralIndex: Record<Locale, Partial<Record<Intl.LDMLPluralRule, number>>> = {
    uk: { one: 0, few: 1, many: 2, other: 2 },
    ru: { one: 0, few: 1, many: 2, other: 2 },
    en: { one: 0, other: 1 },
};

/**
 * Pick the plural form in Laravel's format: `one|few|many`, `{0} none|[1,*] some`.
 */
export function choice(
    locale: Locale,
    key: string,
    count: number,
    replacements: Replacements = {},
    dictionaries: Record<Locale, Dictionary> = interfaceTexts,
): string {
    const text = translate(locale, key, {}, dictionaries);

    if (text === key) {
        return key;
    }

    const segments = text.split('|');
    const explicit = segments.find((segment) => matchesCondition(segment, count) === true);

    let form: string;

    if (explicit !== undefined) {
        form = explicit.replace(explicitCondition, '');
    } else {
        const plain = segments.map((segment) => segment.replace(explicitCondition, ''));
        const category = new Intl.PluralRules(locale).select(count);
        const index = Math.min(pluralIndex[locale][category] ?? plain.length - 1, plain.length - 1);

        form = plain[index];
    }

    return replace(form, { count, ...replacements });
}

/**
 * Texts in the language of the current page, for use inside components.
 */
export function useTrans() {
    const page = usePage<SharedProps>();
    const locale = computed<Locale>(() => page.props.locale);

    return {
        locale,
        t: (key: string, replacements: Replacements = {}): string => translate(locale.value, key, replacements),
        choice: (key: string, count: number, replacements: Replacements = {}): string =>
            choice(locale.value, key, count, replacements),
    };
}
