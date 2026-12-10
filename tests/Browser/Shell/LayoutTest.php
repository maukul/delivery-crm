<?php

use Tests\Fixtures\Models\Country;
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

it('shows up to two more page actions as buttons', function () {
    $page = visit(route('admin.test.page-actions', ['count' => 2], absolute: false));

    $page->assertVisible('[data-action="export"]')
        ->assertVisible('[data-action="print"]')
        ->assertVisible('[data-action="create"]')
        ->assertDontSee('Archive')
        ->assertTitle('Page with actions — Delivery CRM');

    BrowserAssertions::assertConsoleClean($page);
});

it('moves three more page actions into the action menu', function () {
    $page = visit(route('admin.test.page-actions', ['count' => 3], absolute: false));

    $page->assertMissing('[data-action="export"]')
        ->assertVisible('[data-action="create"]')
        ->click('[aria-label="'.__('ui.common.more', locale: 'uk').'"]')
        ->assertVisible('[role="menuitem"]:has-text("Export")')
        ->assertVisible('[role="menuitem"]:has-text("Print")')
        ->assertVisible('[role="menuitem"]:has-text("Archive")');

    BrowserAssertions::assertConsoleClean($page);
});

it('shows the menu, the top bar with both switchers and the version in the footer', function () {
    config(['app.version' => '2.4.1']);

    $page = visit('/admin');

    $page->assertVisible('#main-menu')
        ->assertSeeIn('header:not(#content header)', 'Delivery CRM')
        ->assertVisible('#locale-switcher')
        ->assertVisible('#theme-switcher')
        ->assertSeeIn('footer:not(#content footer)', 'Версія 2.4.1');

    BrowserAssertions::assertConsoleClean($page);
});

it('names the tab after the trash and its section', function () {
    Country::factory()->create()->delete();

    $page = visit('/admin/countries/trash');

    $page->assertTitle('Кошик: Тестові записи — Delivery CRM');
});
