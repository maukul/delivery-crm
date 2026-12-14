<?php

use Tests\Support\Browser\BrowserAssertions;

const DICTIONARIES_MENU = '#main-menu [role="group"][aria-labelledby="menu-section-dictionaries"]';

it('lists the four dictionaries first in their own menu section', function () {
    $page = visit('/admin');

    $page->assertSeeIn('#menu-section-dictionaries', 'Довідники');

    $items = $page->script(<<<'JS'
        Array.from(document.querySelectorAll('#main-menu [role="group"][aria-labelledby="menu-section-dictionaries"] a'))
            .map((link) => [link.textContent.trim(), new URL(link.href).pathname])
        JS);

    expect(array_slice($items, 0, 4))->toBe([
        ['Послуги', '/admin/services'],
        ['Типи доставки', '/admin/delivery-types'],
        ['Типи вантажу', '/admin/cargo-types'],
        ['Валюти', '/admin/currencies'],
    ]);

    $page->click(DICTIONARIES_MENU.' a:has-text("Валюти")')
        ->assertSeeIn('#content h1', 'Валюти')
        ->assertAttribute(DICTIONARIES_MENU.' a:has-text("Валюти")', 'aria-current', 'page');

    BrowserAssertions::assertConsoleClean($page);
});
