<?php

use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use Tests\Support\Browser\BrowserAssertions;
use Tests\Support\Browser\DictionaryWalk;

const TRANSFER_DIALOG = '[role="alertdialog"]';

/**
 * Brovary district of Kyiv region with two settlements, and Chernihiv region of the same country.
 *
 * @return array{district: District, chernihiv: Region, settlements: list<Settlement>}
 */
function districtWithSettlements(): array
{
    $kyiv = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $chernihiv = Region::factory()->for($kyiv->country)->create(['name' => ['uk' => 'Чернігівська']]);
    $district = District::factory()->for($kyiv)->create(['name' => ['uk' => 'Броварський']]);
    $settlements = [
        Settlement::factory()->inDistrict($district)->create(['name' => ['uk' => 'Бровари']]),
        Settlement::factory()->inDistrict($district)->create(['name' => ['uk' => 'Калинівка']]),
    ];

    return compact('district', 'chernihiv', 'settlements');
}

it('asks before a new region moves the settlements along, and keeps the form on cancel', function () {
    ['district' => $district, 'chernihiv' => $chernihiv, 'settlements' => $settlements] = districtWithSettlements();
    $kyivId = $district->region_id;

    $page = visit("/admin/geo/districts/{$district->id}/edit");

    $page->clear('#field-region_id')
        ->type('#field-region_id', 'черн')
        ->click('[role="option"]:has-text("Чернігівська")')
        ->click('#content [data-action="save"]');

    $page->assertSeeIn(TRANSFER_DIALOG, 'Перенести разом із вкладеними записами?')
        ->assertSeeIn(TRANSFER_DIALOG, 'населені пункти — 2')
        ->click('[data-dialog-cancel]')
        ->assertMissing(TRANSFER_DIALOG)
        ->assertPathIs("/admin/geo/districts/{$district->id}/edit")
        ->assertValue('#field-region_id', 'Чернігівська')
        ->assertDontSee('У формі');

    expect($district->fresh()->region_id)->toBe($kyivId)
        ->and($settlements[0]->fresh()->region_id)->toBe($kyivId);

    $page->click('#content [data-action="save"]')
        ->assertSeeIn(TRANSFER_DIALOG, 'населені пункти — 2')
        ->click('[data-dialog-confirm]');
    DictionaryWalk::waitForPath($page, '/admin/geo/districts');

    $page->assertSee('Запис «Броварський» збережено.')
        ->assertSee('Разом із записом перенесено: населені пункти — 2.');

    // The region field asked only for what was typed: a stray request beside the save would take its messages.
    $lookups = $page->script('performance.getEntriesByType("resource").map((entry) => decodeURIComponent(entry.name)).filter((name) => name.includes("/admin/geo/lookup/"))');
    expect($lookups)->toHaveCount(1)
        ->and($lookups[0])->toContain('q=черн');

    expect($district->fresh()->region_id)->toBe($chernihiv->id)
        ->and(array_map(fn (Settlement $settlement): int => $settlement->fresh()->region_id, $settlements))->toBe([$chernihiv->id, $chernihiv->id]);

    BrowserAssertions::assertConsoleClean($page);
});

it('saves a new region at once when nothing moves along', function () {
    $kyiv = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $chernihiv = Region::factory()->for($kyiv->country)->create(['name' => ['uk' => 'Чернігівська']]);
    $district = District::factory()->for($kyiv)->create(['name' => ['uk' => 'Броварський']]);

    $page = visit("/admin/geo/districts/{$district->id}/edit");

    $page->clear('#field-region_id')
        ->type('#field-region_id', 'черн')
        ->click('[role="option"]:has-text("Чернігівська")')
        ->click('#content [data-action="save"]');
    DictionaryWalk::waitForPath($page, '/admin/geo/districts');

    $page->assertMissing(TRANSFER_DIALOG)
        ->assertSee('Запис «Броварський» збережено.');

    expect($district->fresh()->region_id)->toBe($chernihiv->id);
});
