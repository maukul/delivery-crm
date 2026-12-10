import { computed, type ComputedRef } from 'vue';
import { formatNumber } from '../lib/format';
import { useTrans } from '../lib/i18n';
import type { Locale } from '../types';

/**
 * «Found in other languages: Ukrainian — 3, Russian — 1» for matches of a search in the other
 * interface languages; languages without matches are left out, and with none there is no hint.
 */
export function useOtherLocalesHint(counts: () => Partial<Record<Locale, number>>): ComputedRef<string | null> {
    const { t, choice, locale } = useTrans();

    return computed<string | null>(() => {
        const matches = (Object.entries(counts()) as [Locale, number][]).filter(([, count]) => count > 0);

        if (matches.length === 0) {
            return null;
        }

        const list = matches
            .map(([language, count]) =>
                t('ui.search.match', { language: t(`ui.search.inLocale.${language}`), count: formatNumber(count, locale.value) }),
            )
            .join(', ');

        return choice('ui.search.otherLocales', matches.length, { matches: list });
    });
}
