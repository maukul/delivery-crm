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
            ->where('title', 'Admin panel')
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
