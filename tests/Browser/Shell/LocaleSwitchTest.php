<?php

use Tests\Fixtures\Models\Country;
use Tests\Support\Browser\BrowserAssertions;

it('switches the interface language from the top bar and keeps focus on the switcher', function () {
    $page = visit('/admin');

    $page->assertSee('Розділи — у меню')
        ->click('#locale-switcher')
        ->assertAttribute('[role="menuitemradio"][lang="uk"]', 'aria-checked', 'true')
        ->assertAttribute('[role="menuitemradio"][lang="en"]', 'aria-checked', 'false')
        ->assertSee('Русский')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertSee('Sections are in the menu')
        ->assertAttribute('html[lang]', 'lang', 'en')
        ->assertPathIs('/admin')
        ->assertFocused('#locale-switcher')
        ->assertAttribute('#locale-switcher', 'aria-label', 'Interface language');

    $page->click('#locale-switcher')
        ->assertAttribute('[role="menuitemradio"][lang="en"]', 'aria-checked', 'true');

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps the page and the search of a list when the language changes', function () {
    foreach (range(1, 30) as $number) {
        Country::factory()->create(['name' => ['uk' => "Київ {$number}", 'en' => "Київ {$number}"]])->delete();
    }

    $page = visit('/admin/countries/trash?search=киї&page=2');

    $page->assertSee('26–30 із 30')
        ->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertSee('Trash: Test records')
        ->assertSee('26–30 of 30')
        ->assertPathIs('/admin/countries/trash')
        ->assertQueryStringHas('search', 'киї')
        ->assertQueryStringHas('page', '2')
        ->assertValue('[data-search-field]', 'киї');

    $page->click('#locale-switcher')
        ->assertAttribute('[role="menuitemradio"][lang="en"]', 'aria-checked', 'true');

    BrowserAssertions::assertConsoleClean($page);
});

it('asks before switching the language of a changed form', function () {
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->type('#field-code', 'PL')
        ->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertSeeIn('[role="alertdialog"]', 'Закрити без збереження?')
        ->click('[data-dialog-cancel]')
        ->assertMissing('[role="alertdialog"]')
        ->assertAttribute('html[lang]', 'lang', 'uk')
        ->assertValue('#field-code', 'PL');

    $page->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]')
        ->click('[data-dialog-confirm]')
        ->assertSeeIn('#content h1', 'Edit: Ukraine')
        ->assertAttribute('html[lang]', 'lang', 'en')
        ->assertValue('#field-code', 'UA')
        ->assertPathIs("/admin/countries/{$country->id}/edit");

    expect($country->fresh()->code)->toBe('UA');
});
