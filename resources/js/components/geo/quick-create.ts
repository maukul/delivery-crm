import type { LookupItem } from '../form/lookup';

/**
 * What the short form of a settlement sends.
 */
export type QuickSettlement = {
    name: { uk: string };
    country_id: number | null;
    region_id: number | null;
    district_id: number | null;
    postal_code: string;
};

/**
 * What came of it: the new settlement, the one that already exists, errors by field, or a failure
 * with the status of the answer, null when there was none.
 */
export type QuickCreateResult =
    | { type: 'created'; item: LookupItem }
    | { type: 'duplicate'; item: LookupItem }
    | { type: 'invalid'; errors: Record<string, string> }
    | { type: 'failed'; status: number | null };

export type SettlementSender = (url: string, settlement: QuickSettlement) => Promise<QuickCreateResult>;

type ErrorAnswer = {
    errors?: Record<string, string[]>;
    duplicate?: LookupItem;
};

/**
 * The CSRF token that the server keeps in a cookie for scripts.
 */
export function xsrfToken(cookies: string): string {
    const cookie = cookies.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie === undefined ? '' : decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
}

/**
 * Create the settlement without leaving the page.
 */
export const sendSettlement: SettlementSender = async (url, settlement) => {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(document.cookie),
            },
            body: JSON.stringify(settlement),
        });

        if (response.ok) {
            return { type: 'created', item: (await response.json()) as LookupItem };
        }

        if (response.status !== 422) {
            return { type: 'failed', status: response.status };
        }

        const answer = (await response.json()) as ErrorAnswer;

        if (answer.duplicate) {
            return { type: 'duplicate', item: answer.duplicate };
        }

        return { type: 'invalid', errors: Object.fromEntries(Object.entries(answer.errors ?? {}).map(([field, messages]) => [field, messages[0] ?? ''])) };
    } catch {
        return { type: 'failed', status: null };
    }
};
