import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { QUICK_CREATE_TIMEOUT_MS, sendSettlement, xsrfToken, type QuickSettlement } from './quick-create';

const settlement: QuickSettlement = { name: { uk: 'Гора' }, country_id: 1, region_id: null, district_id: null, postal_code: '' };

function answer(status: number, body: unknown): void {
    vi.mocked(fetch).mockResolvedValue(new Response(JSON.stringify(body), { status }));
}

beforeEach(() => {
    vi.stubGlobal('fetch', vi.fn());
    vi.stubGlobal('document', { cookie: 'theme=dark; XSRF-TOKEN=abc%3D' });
});

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('xsrfToken', () => {
    it('reads the decoded token among other cookies, or nothing', () => {
        expect(xsrfToken('theme=dark; XSRF-TOKEN=abc%3D; locale=uk')).toBe('abc=');
        expect(xsrfToken('theme=dark')).toBe('');
    });
});

describe('sendSettlement', () => {
    it('posts the settlement with the token and gives the new one', async () => {
        answer(201, { id: 5, label: 'Гора (Україна)' });

        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'created', item: { id: 5, label: 'Гора (Україна)' } });

        const [url, request] = vi.mocked(fetch).mock.calls[0]!;
        expect(url).toBe('/settlements');
        expect(request).toMatchObject({ method: 'POST', body: JSON.stringify(settlement), headers: { 'X-XSRF-TOKEN': 'abc=' } });
    });

    it('gives the settlement that already exists', async () => {
        answer(422, { errors: { 'name.uk': ['Уже є.'] }, duplicate: { id: 3, label: 'Гора (Україна)' } });

        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'duplicate', item: { id: 3, label: 'Гора (Україна)' } });
    });

    it('gives the first error of each field', async () => {
        answer(422, { errors: { postal_code: ['Перша.', 'Друга.'] } });

        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'invalid', errors: { postal_code: 'Перша.' } });
    });

    it('reports an answer it cannot read with its status', async () => {
        for (const status of [201, 422]) {
            vi.mocked(fetch).mockResolvedValue(new Response('<html></html>', { status }));
            expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'failed', status });
        }

        answer(201, { message: 'ok' });
        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'failed', status: 201 });

        answer(422, { message: 'Invalid.' });
        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'failed', status: 422 });
    });

    it('gives up on a server that does not answer', async () => {
        const signal = AbortSignal.abort();
        const timeout = vi.spyOn(AbortSignal, 'timeout').mockReturnValue(signal);
        vi.mocked(fetch).mockImplementation((_url, request) => (request?.signal?.aborted ? Promise.reject(new DOMException('', 'TimeoutError')) : new Promise(() => {})));

        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'failed', status: null });
        expect(timeout).toHaveBeenCalledWith(QUICK_CREATE_TIMEOUT_MS);
        timeout.mockRestore();
    });

    it('tells a refused request from a lost connection', async () => {
        answer(419, {});
        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'failed', status: 419 });

        vi.mocked(fetch).mockRejectedValue(new TypeError('offline'));
        expect(await sendSettlement('/settlements', settlement)).toEqual({ type: 'failed', status: null });
    });
});
