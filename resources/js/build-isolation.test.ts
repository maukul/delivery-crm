import { describe, expect, it } from 'vitest';

type Manifest = Record<string, { file: string; src?: string; imports?: string[]; dynamicImports?: string[] }>;

const found = import.meta.glob<Manifest>('../../public/build/manifest.json', { eager: true, import: 'default' });
const manifest = Object.values(found)[0];

const forbidden = ['.stories.', '.storybook', 'tests/Fixtures'];

describe('regular build', () => {
    it('has a manifest to check', () => {
        expect(manifest, 'public/build/manifest.json is missing: run `npm run build` before `npm test`.').toBeDefined();
    });

    it('ships no showcase stories or test-only code', () => {
        const entries = Object.entries(manifest ?? {}).flatMap(([key, chunk]) => [
            key,
            chunk.file,
            chunk.src ?? '',
            ...(chunk.imports ?? []),
            ...(chunk.dynamicImports ?? []),
        ]);

        const leaks = entries.filter((entry) => forbidden.some((fragment) => entry.includes(fragment)));

        expect(leaks).toEqual([]);
    });
});
