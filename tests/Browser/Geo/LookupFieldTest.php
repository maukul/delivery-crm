<?php

use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use Tests\Support\Browser\BrowserAssertions;

const GEO_LOOKUP_DEMO = '/admin/test/geo-lookup-demo';

/**
 * Kyiv region with Boryspil district, and Lviv region with Lviv district.
 *
 * @return array{kyiv: Region, lviv: Region}
 */
function lookupRegions(): array
{
    $kyiv = Region::factory()->create(['name' => ['uk' => 'Київська']]);
    $lviv = Region::factory()->create(['name' => ['uk' => 'Львівська']]);
    District::factory()->for($kyiv)->create(['name' => ['uk' => 'Бориспільський']]);
    District::factory()->for($lviv)->create(['name' => ['uk' => 'Львівський']]);

    return compact('kyiv', 'lviv');
}

it('asks for two characters, then suggests and chooses with the keyboard', function () {
    lookupRegions();

    $page = visit(GEO_LOOKUP_DEMO);

    $page->type('#field-region', 'к')
        ->assertSee('Введіть щонайменше 2 символи')
        ->type('#field-region', 'ки')
        ->assertSee('Київська')
        ->assertDontSee('Львівська')
        ->keys('#field-region', 'ArrowDown')
        ->keys('#field-region', 'Enter')
        ->assertValue('#field-region', 'Київська');

    BrowserAssertions::assertConsoleClean($page);
});

it('clears the district when another region is chosen', function () {
    lookupRegions();

    $page = visit(GEO_LOOKUP_DEMO);

    $page->type('#field-region', 'ки')
        ->click('[role="option"]:has-text("Київська")')
        ->type('#field-district', 'бори')
        ->click('[role="option"]:has-text("Бориспільський (Київська)")')
        ->assertValue('#field-district', 'Бориспільський (Київська)')
        ->clear('#field-region')
        ->type('#field-region', 'ль')
        ->click('[role="option"]:has-text("Львівська")')
        ->assertValue('#field-district', '');

    $page->type('#field-district', 'бори')
        ->assertSee('Нічого не знайдено');
});

it('keeps the chosen value after the form is rejected', function () {
    lookupRegions();

    $page = visit(GEO_LOOKUP_DEMO);

    $page->type('#field-region', 'ки')
        ->click('[role="option"]:has-text("Київська")')
        ->click('[data-test="submit"]')
        ->assertVisible('#field-note-error')
        ->assertValue('#field-region', 'Київська');
});

it('shows a saved value in the trash with its mark', function () {
    $settlement = Settlement::factory()->inRegion(Region::factory()->create(['name' => ['uk' => 'Київська']]))->create(['name' => ['uk' => 'Гора']]);
    $settlement->delete();

    $page = visit(GEO_LOOKUP_DEMO.'?settlement='.$settlement->id);

    $page->assertValue('#field-settlement', 'Гора (Київська)')
        ->assertSeeIn('#content [data-lookup-trashed]', 'У кошику');
});
