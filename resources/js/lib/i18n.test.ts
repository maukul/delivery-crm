import { afterEach, describe, expect, it, vi } from 'vitest';
import { choice, translate } from './i18n';

const dictionaries = {
    uk: {
        records: ':count запис|:count записи|:count записів',
        results: '{0} Нічого не знайдено|[1,*] Знайдено :count',
        greeting: 'Привіт, :name! :Name — :NAME',
        prefix: ':title і :titles',
    },
    ru: { records: ':count запись|:count записи|:count записей' },
    en: { records: ':count record|:count records' },
};

describe('translate', () => {
    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('reads interface texts by dotted key', () => {
        expect(translate('uk', 'ui.home.title')).toBe('Головна');
        expect(translate('ru', 'ui.home.title')).toBe('Главная');
        expect(translate('en', 'ui.home.title')).toBe('Home');
    });

    it('replaces placeholders in the three Laravel cases', () => {
        expect(translate('uk', 'greeting', { name: 'олена' }, dictionaries)).toBe('Привіт, олена! Олена — ОЛЕНА');
    });

    it('does not replace a shorter placeholder inside a longer one', () => {
        expect(translate('uk', 'prefix', { title: 'A', titles: 'B' }, dictionaries)).toBe('A і B');
    });

    it('keeps placeholders inside replacement values as they are', () => {
        expect(translate('uk', 'prefix', { titles: 'Depot :title', title: ':TITLE' }, dictionaries)).toBe(
            ':TITLE і Depot :title',
        );
        expect(translate('uk', 'greeting', { name: ':Name' }, dictionaries)).toBe('Привіт, :Name! :Name — :NAME');
    });

    it('returns the key and reports a missing text', () => {
        const error = vi.spyOn(console, 'error').mockImplementation(() => undefined);

        expect(translate('uk', 'ui.nothing.here')).toBe('ui.nothing.here');
        expect(error).toHaveBeenCalledWith(expect.stringContaining('ui.nothing.here'));
    });
});

describe('choice', () => {
    it.each([
        [1, '1 запис'],
        [2, '2 записи'],
        [4, '4 записи'],
        [5, '5 записів'],
        [11, '11 записів'],
        [21, '21 запис'],
        [22, '22 записи'],
        [0, '0 записів'],
    ])('uses the Ukrainian form for %i', (count, expected) => {
        expect(choice('uk', 'records', count, {}, dictionaries)).toBe(expected);
    });

    it.each([
        [1, '1 запись'],
        [3, '3 записи'],
        [12, '12 записей'],
        [101, '101 запись'],
    ])('uses the Russian form for %i', (count, expected) => {
        expect(choice('ru', 'records', count, {}, dictionaries)).toBe(expected);
    });

    it.each([
        [1, '1 record'],
        [0, '0 records'],
        [2, '2 records'],
    ])('uses the English form for %i', (count, expected) => {
        expect(choice('en', 'records', count, {}, dictionaries)).toBe(expected);
    });

    it('prefers explicit counts and ranges', () => {
        expect(choice('uk', 'results', 0, {}, dictionaries)).toBe('Нічого не знайдено');
        expect(choice('uk', 'results', 7, {}, dictionaries)).toBe('Знайдено 7');
    });
});
