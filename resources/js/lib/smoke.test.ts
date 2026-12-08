import { describe, expect, it } from 'vitest';

const env = (globalThis as { process?: { env: Record<string, string | undefined> } }).process?.env ?? {};

describe('test environment', () => {
    it('runs in the time zone of its project', () => {
        const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        expect(zone).toBe(env.TZ);
    });
});
