<?php

use Tests\Fixtures\Models\Country;
use Tests\Support\Browser\BrowserAssertions;

it('removes an emptied optional language on save', function () {
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->click('#content [role="tab"]:has-text("en")')
        ->assertValue('#field-name-en', 'Kyiv')
        ->clear('#field-name-en')
        ->click('#content [data-action="save"]');
    BrowserAssertions::waitUntil($page, "window.location.pathname === '/admin/countries'");
    $page->assertSee('Запис «Київ» збережено.');

    expect($country->fresh()->name->toArray())->toBe(['uk' => 'Київ']);
});
