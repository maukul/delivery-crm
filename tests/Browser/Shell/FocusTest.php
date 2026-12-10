<?php

use Tests\Support\Browser\BrowserAssertions;

it('offers a skip link first that moves focus to the content', function () {
    $page = visit('/admin');

    $page->keys('body:has(#content)', 'Tab')
        ->assertFocused('a[href="#content"]')
        ->assertVisible('a[href="#content"]')
        ->keys('a[href="#content"]', 'Enter')
        ->assertFocused('#content');

    BrowserAssertions::assertConsoleClean($page);
});

it('moves focus to the title of the page opened inside the admin', function () {
    $page = visit(route('admin.test.probe', absolute: false));

    $page->click('[data-test="home-link"]')
        ->assertSee('Розділи — у меню')
        ->assertFocused('#content h1')
        ->assertSeeIn('[aria-live="polite"]', 'Головна');

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps focus where it was on the first page load', function () {
    $page = visit('/admin');

    $page->assertNotFocused('#content h1');
});
