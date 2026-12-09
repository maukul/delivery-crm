<?php

use Inertia\Testing\AssertableInertia as Assert;

it('uses ukrainian when no language is chosen', function () {
    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'uk')
            ->where('locales', ['uk', 'ru', 'en'])
        );
});

it('falls back to ukrainian for an unsupported language in the session', function () {
    $this->withSession(['locale' => 'de'])
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'uk'));
});

it('keeps the chosen language for the rest of the session', function () {
    $this->from('/admin')
        ->put('/admin/locale', ['locale' => 'en'])
        ->assertRedirect('/admin')
        ->assertSessionHasNoErrors();

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
            ->where('title', 'Home')
        );

    $this->flushSession();

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'uk'));
});

it('rejects an unsupported language', function () {
    $this->from('/admin')
        ->put('/admin/locale', ['locale' => 'de'])
        ->assertRedirect('/admin')
        ->assertSessionHasErrors('locale');

    expect(session('locale'))->toBeNull();

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'uk'));
});

it('does not change the language on a read request', function () {
    $this->get('/admin/locale?locale=en')->assertMethodNotAllowed();

    expect(session('locale'))->toBeNull();
});

it('copies the chosen language to a plain cookie for error pages', function () {
    $response = $this->from('/admin')->put('/admin/locale', ['locale' => 'en']);

    $response->assertPlainCookie('admin_locale', 'en');

    $cookie = collect($response->headers->getCookies())->firstWhere(fn ($cookie) => $cookie->getName() === 'admin_locale');

    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(364)->getTimestamp());
});

it('copies the session language to the cookie when they differ', function () {
    $this->withSession(['locale' => 'ru'])
        ->withUnencryptedCookie('admin_locale', 'en')
        ->get('/admin')
        ->assertPlainCookie('admin_locale', 'ru');
});

it('leaves the language cookie alone when it matches the session', function () {
    $this->withSession(['locale' => 'ru'])
        ->withUnencryptedCookie('admin_locale', 'ru')
        ->get('/admin')
        ->assertCookieMissing('admin_locale');
});
