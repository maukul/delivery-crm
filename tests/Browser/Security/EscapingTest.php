<?php

use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;
use Tests\Support\Browser\BrowserAssertions;

const MARKUP_NAME = '<img src=x onerror=alert(1)>';

const NO_INJECTED_IMAGE = 'document.querySelector(\'img[src="x"]\') === null';

it('shows a record name as text in the trash, its dialogs and toasts', function () {
    $country = Country::factory()->create(['name' => ['uk' => MARKUP_NAME]]);
    $country->delete();

    $page = visit('/admin/countries/trash');

    $page->assertSeeIn("#content tr[data-row-id=\"{$country->id}\"]", MARKUP_NAME)
        ->click("#content tr[data-row-id=\"{$country->id}\"] [data-action=\"restore\"]")
        ->assertSeeIn('[role="alertdialog"]', 'Запис «'.MARKUP_NAME.'» повернеться в список розділу.')
        ->assertScript(NO_INJECTED_IMAGE)
        ->click('[data-dialog-confirm]')
        ->assertSeeIn('[data-tone="success"]', 'Запис «'.MARKUP_NAME.'» відновлено.')
        ->assertScript(NO_INJECTED_IMAGE);

    BrowserAssertions::assertConsoleClean($page);
});

it('shows a record name as text in the dialog of the list', function () {
    $country = Country::factory()->create(['name' => ['uk' => MARKUP_NAME]]);

    $page = visit('/admin/countries');

    $page->assertSeeIn("#content tr[data-row-id=\"{$country->id}\"]", MARKUP_NAME)
        ->click("#content tr[data-row-id=\"{$country->id}\"] [data-action=\"delete\"]")
        ->assertSeeIn('[role="alertdialog"]', 'Запис «'.MARKUP_NAME.'» потрапить у кошик.')
        ->assertScript(NO_INJECTED_IMAGE);
});

it('shows the name of a parent in the trash as text in a refusal', function () {
    $country = Country::factory()->create(['name' => ['uk' => MARKUP_NAME]]);
    $region = Region::factory()->for($country)->create();
    $region->delete();
    $country->delete();

    $page = visit('/admin/regions/trash');

    $page->click("#content tr[data-row-id=\"{$region->id}\"] [data-action=\"restore\"]")
        ->click('[data-dialog-confirm]')
        ->assertSeeIn('[data-tone="error"]', 'батьківський запис «'.MARKUP_NAME.'» у кошику')
        ->assertScript(NO_INJECTED_IMAGE);
});

it('shows a record name as text in the title of its form and of the tab', function () {
    $country = Country::factory()->create(['name' => ['uk' => MARKUP_NAME]]);

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->assertSeeIn('#content h1', 'Редагування: '.MARKUP_NAME)
        ->assertTitle('Редагування: '.MARKUP_NAME.' — Delivery CRM')
        ->assertScript(NO_INJECTED_IMAGE);

    BrowserAssertions::assertConsoleClean($page);
});
