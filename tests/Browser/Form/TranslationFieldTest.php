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

const DEMO_FORM = '/admin/test/fields-demo';

function languageTab(string $locale): string
{
    $position = ['uk' => 1, 'ru' => 2, 'en' => 3][$locale];

    return "#content [role=\"tab\"]:nth-child({$position})";
}

it('shows rejected languages in the summary and under the field and keeps what was typed', function () {
    $page = visit(DEMO_FORM);

    $page->click(languageTab('ru'))
        ->type('#field-title-ru', 'Киев')
        ->type('#field-note', 'Примітка')
        ->click('#content [data-action="save"]')
        ->assertSeeIn('#content form > section', 'Назва (англійська)')
        ->assertFocused('#content form > section')
        ->assertAttribute(languageTab('en'), 'aria-selected', 'true')
        ->assertVisible('#field-title-en-error')
        ->assertMissing('[data-tone]')
        ->assertValue('#field-note', 'Примітка');

    $page->click(languageTab('uk'))
        ->assertValue('#field-title-uk', 'Київ')
        ->click(languageTab('ru'))
        ->assertValue('#field-title-ru', 'Киев');

    $page->click('#content form > section a[href="#field-title-en"]')
        ->assertAttribute(languageTab('en'), 'aria-selected', 'true');
    BrowserAssertions::waitUntil($page, "document.activeElement?.id === 'field-title-en'");
});

it('marks required and filled languages', function () {
    $page = visit(DEMO_FORM);

    $page->assertSeeIn(languageTab('uk'), 'обов’язкове')
        ->assertDontSeeIn(languageTab('ru'), 'обов’язкове')
        ->assertSeeIn(languageTab('en'), 'обов’язкове')
        ->assertDontSeeIn(languageTab('uk'), 'не заповнено')
        ->assertSeeIn(languageTab('ru'), 'не заповнено')
        ->assertSeeIn(languageTab('en'), 'не заповнено')
        ->assertAttribute(languageTab('uk'), 'aria-selected', 'true')
        ->assertAttribute('#field-title-label', 'for', 'field-title-uk');

    $page->click(languageTab('ru'))
        ->type('#field-title-ru', '   ')
        ->assertSeeIn(languageTab('ru'), 'не заповнено')
        ->type('#field-title-ru', 'Киев')
        ->assertDontSeeIn(languageTab('ru'), 'не заповнено');
});

it('marks languages with errors until the next save and opens the first one', function () {
    $page = visit(DEMO_FORM);

    $page->click(languageTab('ru'))
        ->type('#field-title-ru', str_repeat('б', 256))
        ->type('#field-note', 'Примітка')
        ->click('#content [data-action="save"]')
        ->assertSeeIn(languageTab('ru'), 'є помилки')
        ->assertSeeIn(languageTab('en'), 'є помилки')
        ->assertDontSeeIn(languageTab('uk'), 'є помилки')
        ->assertAttribute(languageTab('ru'), 'aria-selected', 'true')
        ->assertSeeIn('#field-title-ru-error', 'Назва (російська)');

    $page->type('#field-title-ru', 'Киев')
        ->assertSeeIn(languageTab('ru'), 'є помилки');
});

it('moves between languages with the keyboard', function () {
    $page = visit(DEMO_FORM);

    $page->click(languageTab('uk'));

    foreach (['ArrowRight' => 'ru', 'ArrowRight ' => 'en', 'ArrowRight  ' => 'uk', 'End' => 'en', 'Home' => 'uk', 'ArrowLeft' => 'en'] as $key => $locale) {
        $page->keys(':focus', trim($key))
            ->assertAttribute(languageTab($locale), 'aria-selected', 'true')
            ->assertFocused(languageTab($locale));
    }

    $page->keys(':focus', 'Tab')
        ->assertFocused('#field-title-en');
});

it('counts characters from 80% of the maximum without cutting longer text', function () {
    $page = visit(DEMO_FORM);

    $page->type('#field-title-uk', str_repeat('к', 203))
        ->assertMissing('#field-title-uk-counter')
        ->type('#field-title-uk', str_repeat('к', 204))
        ->assertSeeIn('#field-title-uk-counter', '204 / 255')
        ->type('#field-title-uk', str_repeat('к', 260))
        ->assertSeeIn('#field-title-uk-counter', '260 / 255')
        ->assertAttributeContains('#field-title-uk-counter', 'class', 'text-error-text')
        ->assertScript("document.querySelector('#field-title-uk').value.length", 260);

    $page->click(languageTab('en'))
        ->type('#field-title-en', 'Kyiv')
        ->type('#field-note', 'Примітка')
        ->click('#content [data-action="save"]')
        ->assertAttribute(languageTab('uk'), 'aria-selected', 'true')
        ->assertSeeIn('#field-title-uk-error', '255');
});
