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

type Answer = Partial<LookupItem> & {
    errors?: Record<string, string[]>;
    duplicate?: Partial<LookupItem>;
};

/**
 * The CSRF token that the server keeps in a cookie for scripts.
 */
export function xsrfToken(cookies: string): string {
    const cookie = cookies.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie === undefined ? '' : decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
}

/**
 * How long to wait for the server: the dialog cannot be closed meanwhile.
 */
export const QUICK_CREATE_TIMEOUT_MS = 15_000;

/**
 * The body as JSON; an empty answer when it is anything else.
 */
async function readAnswer(response: Response): Promise<Answer> {
    try {
        return ((await response.json()) as Answer | null) ?? {};
    } catch {
        return {};
    }
}

function item(answer: Partial<LookupItem> | undefined): LookupItem | null {
    return typeof answer?.id === 'number' && typeof answer.label === 'string' ? { id: answer.id, label: answer.label } : null;
}

/**
 * Create the settlement without leaving the page.
 */
export const sendSettlement: SettlementSender = async (url, settlement) => {
    let response: Response;

    try {
        response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(document.cookie),
            },
            body: JSON.stringify(settlement),
            signal: AbortSignal.timeout(QUICK_CREATE_TIMEOUT_MS),
        });
    } catch {
        return { type: 'failed', status: null };
    }

    const answer = await readAnswer(response);
    const created = response.ok ? item(answer) : null;
    const duplicate = response.status === 422 ? item(answer.duplicate) : null;

    if (created) {
        return { type: 'created', item: created };
    }

    if (duplicate) {
        return { type: 'duplicate', item: duplicate };
    }

    if (response.status === 422 && answer.errors) {
        return { type: 'invalid', errors: Object.fromEntries(Object.entries(answer.errors).map(([field, messages]) => [field, messages[0] ?? ''])) };
    }

    return { type: 'failed', status: response.status };
};
