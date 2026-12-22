<?php

use App\Models\Geo\Settlement;
use Tests\Support\Browser\BrowserAssertions;

it('shows the error of an alternative name under its own line and keeps it there when another line is removed', function () {
    $settlement = Settlement::factory()->create(['name' => ['uk' => 'Дніпро']]);

    $page = visit("/admin/geo/settlements/{$settlement->id}/edit");

    $page->click('[id="field-aliases-add"]')
        ->type('[id="field-aliases.0"]', 'Днепр')
        ->click('[id="field-aliases-add"]')
        ->click('[id="field-aliases-add"]')
        ->type('[id="field-aliases.2"]', str_repeat('а', 256))
        ->click('#content [data-action="save"]')
        ->assertVisible('[id="field-aliases.2-error"]')
        ->assertMissing('[id="field-aliases.1-error"]')
        ->click('[aria-label="Прибрати рядок 1"]')
        ->assertVisible('[id="field-aliases.1-error"]')
        ->assertMissing('[id="field-aliases.0-error"]')
        ->click('[aria-label="Прибрати рядок 2"]')
        ->assertMissing('[id="field-aliases.0-error"]')
        ->assertMissing('[id="field-aliases.1-error"]');

    BrowserAssertions::assertConsoleClean($page);
});

it('offers the countries as soon as the field opens', function () {
    $settlement = Settlement::factory()->create();
    $country = $settlement->country->name->get('uk');

    $page = visit('/admin/geo/settlements/create');

    $page->click('#field-country_id')
        ->assertSeeIn('[role="listbox"]', $country);
});
