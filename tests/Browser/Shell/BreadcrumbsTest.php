<?php

use Tests\Support\Browser\BrowserAssertions;

const BREADCRUMBS = 'nav[aria-label="Хлібні крихти"]';

it('shows every level of a nested page with links to the pages that exist', function () {
    $page = visit('/admin/countries/trash');

    $wide = BREADCRUMBS.' ol:first-child';

    $page->assertCount("{$wide} > li", 4)
        ->assertAttribute("{$wide} > li:nth-child(1) a", 'href', '/admin')
        ->assertSeeIn("{$wide} > li:nth-child(1)", 'Головна')
        ->assertSeeIn("{$wide} > li:nth-child(2)", 'Довідники')
        ->assertCount("{$wide} > li:nth-child(2) a", 0)
        ->assertAttribute("{$wide} > li:nth-child(3) a", 'href', '/admin/countries')
        ->assertSeeIn("{$wide} > li:nth-child(3)", 'Тестові записи')
        ->assertSeeIn("{$wide} > li:nth-child(4) [aria-current=\"page\"]", 'Кошик')
        ->assertCount("{$wide} > li:nth-child(4) a", 0);

    $page->navigate('/admin')
        ->assertMissing(BREADCRUMBS);

    BrowserAssertions::assertConsoleClean($page);
});

it('folds the middle levels into a menu on a narrow screen', function () {
    $page = visit('/admin/countries/trash')->resize(1024, 768);

    $narrow = BREADCRUMBS.' ol:last-child';

    $page->assertVisible($narrow)
        ->assertSeeIn("{$narrow} > li:first-child", 'Головна')
        ->assertSeeIn("{$narrow} > li:last-child [aria-current=\"page\"]", 'Кошик')
        ->assertDontSeeIn($narrow, 'Тестові записи')
        ->click("{$narrow} button[aria-label=\"Інші рівні\"]")
        ->assertSeeIn('[role="menu"]', 'Довідники')
        ->assertAttribute('[role="menu"] a[role="menuitem"]', 'href', '/admin/countries')
        ->assertSeeIn('[role="menu"] a[role="menuitem"]', 'Тестові записи');

    BrowserAssertions::assertConsoleClean($page);
});
