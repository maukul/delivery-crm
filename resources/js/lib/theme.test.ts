import { describe, expect, it } from 'vitest';
import { applyTheme, readThemeChoice, saveThemeChoice, THEME_KEY } from './theme';

function memoryStorage(initial: Record<string, string> = {}): Pick<Storage, 'getItem' | 'setItem' | 'removeItem'> {
    const values = new Map(Object.entries(initial));

    return {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => void values.set(key, value),
        removeItem: (key) => void values.delete(key),
    };
}

function fakeRoot() {
    const attributes = new Map<string, string>();

    return {
        attributes,
        setAttribute: (name: string, value: string) => void attributes.set(name, value),
        removeAttribute: (name: string) => void attributes.delete(name),
    };
}

describe('readThemeChoice', () => {
    it.each([
        ['dark', 'dark'],
        ['light', 'light'],
        ['purple', 'system'],
        ['', 'system'],
    ])('reads %j as %s', (stored, expected) => {
        expect(readThemeChoice(memoryStorage({ [THEME_KEY]: stored }))).toBe(expected);
    });

    it('follows the system when nothing is saved', () => {
        expect(readThemeChoice(memoryStorage())).toBe('system');
    });

    it('follows the system when storage is unavailable', () => {
        const broken = {
            getItem: () => {
                throw new Error('blocked');
            },
            setItem: () => undefined,
            removeItem: () => undefined,
        };

        expect(readThemeChoice(broken)).toBe('system');
    });
});

describe('saveThemeChoice', () => {
    it('stores a manual choice and forgets it for the system theme', () => {
        const storage = memoryStorage();

        saveThemeChoice('dark', storage);
        expect(storage.getItem(THEME_KEY)).toBe('dark');

        saveThemeChoice('system', storage);
        expect(storage.getItem(THEME_KEY)).toBeNull();
    });
});

describe('applyTheme', () => {
    it('marks the document with a manual choice', () => {
        const root = fakeRoot();

        applyTheme('dark', root);

        expect(root.attributes.get('data-theme')).toBe('dark');
    });

    it('removes the mark so styles follow the system', () => {
        const root = fakeRoot();

        applyTheme('light', root);
        applyTheme('system', root);

        expect(root.attributes.has('data-theme')).toBe(false);
    });
});
