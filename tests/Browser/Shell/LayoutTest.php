<?php

use Tests\Support\Browser\BrowserAssertions;

it('shows the product name from the deployment settings in the top bar and the tab title', function () {
    config(['app.name' => 'Courier Desk']);

    $page = visit('/admin');

    $page->assertSeeIn('header:not(#content header)', 'Courier Desk')
        ->assertTitle('Головна — Courier Desk');

    BrowserAssertions::assertConsoleClean($page);
});

it('sets the document language to the interface language', function () {
    $page = visit('/admin');

    $page->assertAttribute('html[lang]', 'lang', 'uk');

    $page->script(<<<'JS'
        fetch('/admin/locale', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ locale: 'en' }),
        })
        JS);

    $page->navigate('/admin')
        ->assertSee('Home')
        ->assertAttribute('html[lang]', 'lang', 'en');

    BrowserAssertions::assertConsoleClean($page);
});
