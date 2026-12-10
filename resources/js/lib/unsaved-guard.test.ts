import { describe, expect, it, vi } from 'vitest';
import { createUnsavedGuard, type GuardedVisit } from './unsaved-guard';

const here = 'http://localhost/admin/countries/1/edit';

function visit(changes: Partial<GuardedVisit> = {}): GuardedVisit {
    return { method: 'get', url: 'http://localhost/admin/countries', ...changes };
}

describe('unsaved guard', () => {
    it('lets every visit go while no form has unsaved changes', () => {
        const guard = createUnsavedGuard();

        guard.register(() => false);

        expect(guard.hasUnsavedChanges()).toBe(false);
        expect(guard.shouldAsk(visit(), here)).toBe(false);
    });

    it('asks before a visit to another page with unsaved changes', () => {
        const guard = createUnsavedGuard();

        guard.register(() => true);

        expect(guard.shouldAsk(visit(), here)).toBe(true);
        expect(guard.shouldAsk(visit({ url: `${here}?tab=en` }), here)).toBe(true);
    });

    it('lets the form send itself and other requests that change data', () => {
        const guard = createUnsavedGuard();

        guard.register(() => true);

        for (const method of ['post', 'put', 'patch', 'delete'] as const) {
            expect(guard.shouldAsk(visit({ method, url: here }), here)).toBe(false);
        }
    });

    it('lets a reload of the same address go, such as the one after an expired session', () => {
        const guard = createUnsavedGuard();

        guard.register(() => true);

        expect(guard.shouldAsk(visit({ url: here }), here)).toBe(false);
    });

    it('lets a visit marked as already confirmed go', () => {
        const guard = createUnsavedGuard();

        guard.register(() => true);

        expect(guard.shouldAsk(visit({ guard: false }), here)).toBe(false);
    });

    it('forgets a form that is gone', () => {
        const guard = createUnsavedGuard();
        const unregister = guard.register(() => true);

        unregister();

        expect(guard.hasUnsavedChanges()).toBe(false);
    });

    it('keeps a newer form when an older one unregisters late', () => {
        const guard = createUnsavedGuard();
        const unregisterOld = guard.register(() => false);

        guard.register(() => true);
        unregisterOld();

        expect(guard.hasUnsavedChanges()).toBe(true);
    });

    it('confirms leaving at once without unsaved changes', async () => {
        const guard = createUnsavedGuard();
        const ask = vi.fn(async () => false);

        guard.setAsker(ask);
        guard.register(() => false);

        await expect(guard.confirmLeave()).resolves.toBe(true);
        expect(ask).not.toHaveBeenCalled();
    });

    it('asks once and drops the form when the staff member discards the changes', async () => {
        const guard = createUnsavedGuard();
        const ask = vi.fn(async () => true);

        guard.setAsker(ask);
        guard.register(() => true);

        await expect(guard.confirmLeave()).resolves.toBe(true);
        expect(ask).toHaveBeenCalledOnce();
        expect(guard.hasUnsavedChanges()).toBe(false);
    });

    it('keeps the form when the staff member goes on editing', async () => {
        const guard = createUnsavedGuard();

        guard.setAsker(async () => false);
        guard.register(() => true);

        await expect(guard.confirmLeave()).resolves.toBe(false);
        expect(guard.hasUnsavedChanges()).toBe(true);
    });

    it('does not open a second question while one is open', async () => {
        const guard = createUnsavedGuard();
        let answer: (discard: boolean) => void = () => {};
        const ask = vi.fn(() => new Promise<boolean>((resolve) => (answer = resolve)));

        guard.setAsker(ask);
        guard.register(() => true);

        const first = guard.confirmLeave();
        const second = guard.confirmLeave();
        answer(true);

        await expect(first).resolves.toBe(true);
        await expect(second).resolves.toBe(true);
        expect(ask).toHaveBeenCalledOnce();
    });
});
