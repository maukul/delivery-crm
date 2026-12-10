import { describe, expect, it } from 'vitest';
import { createNavigationHistory } from './navigation-history';

describe('navigation history', () => {
    it('has no previous page on the first one', () => {
        const history = createNavigationHistory();

        history.record('http://localhost/admin/countries/1/edit');

        expect(history.previous()).toBeNull();
    });

    it('remembers the admin page before the current one, with its query', () => {
        const history = createNavigationHistory();

        history.record('http://localhost/admin/countries?search=ukr&page=2');
        history.record('http://localhost/admin/countries/1/edit');

        expect(history.previous()).toBe('/admin/countries?search=ukr&page=2');
    });

    it('replaces the current page without moving it back', () => {
        const history = createNavigationHistory();

        history.record('http://localhost/admin');
        history.record('http://localhost/admin/countries?search=u');
        history.record('http://localhost/admin/countries?search=ukr', true);

        expect(history.previous()).toBe('/admin');

        history.record('http://localhost/admin/countries/1/edit');

        expect(history.previous()).toBe('/admin/countries?search=ukr');
    });

    it('ignores a repeated visit to the same address', () => {
        const history = createNavigationHistory();

        history.record('http://localhost/admin/countries');
        history.record('http://localhost/admin/countries/1/edit');
        history.record('http://localhost/admin/countries/1/edit');

        expect(history.previous()).toBe('/admin/countries');
    });

    it('does not offer a page outside the admin', () => {
        const history = createNavigationHistory();

        history.record('http://localhost/login');
        history.record('http://localhost/admin/countries/1/edit');

        expect(history.previous()).toBeNull();
    });
});
