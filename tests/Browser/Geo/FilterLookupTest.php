<?php

use App\Models\Geo\District;
use App\Models\Geo\Region;
use Tests\Support\Browser\BrowserAssertions;

const DISTRICT_ROWS = '#content tbody';

it('filters districts by a region chosen from the suggestions and keeps it after a reload', function () {
    $kyiv = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $lviv = Region::factory()->for($kyiv->country)->create(['name' => ['uk' => 'Львівська']]);
    District::factory()->for($kyiv)->create(['name' => ['uk' => 'Броварський']]);
    District::factory()->for($lviv)->create(['name' => ['uk' => 'Стрийський']]);

    $page = visit('/admin/geo/districts');

    $page->assertSeeIn(DISTRICT_ROWS, 'Броварський')
        ->assertSeeIn(DISTRICT_ROWS, 'Стрийський')
        ->type('#filter-region', 'льв')
        ->click('[role="option"]:has-text("Львівська")')
        ->click('#content button[type="submit"]:has-text("Застосувати")');
    BrowserAssertions::waitUntil($page, "new URLSearchParams(window.location.search).get('filter[region]') === '{$lviv->id}'");

    $page->assertSeeIn(DISTRICT_ROWS, 'Стрийський')
        ->assertDontSeeIn(DISTRICT_ROWS, 'Броварський');

    $page->refresh();

    $page->assertValue('#filter-region', 'Львівська')
        ->assertSee('Активний фільтр')
        ->assertSeeIn(DISTRICT_ROWS, 'Стрийський')
        ->assertDontSeeIn(DISTRICT_ROWS, 'Броварський');

    BrowserAssertions::assertConsoleClean($page);
});
