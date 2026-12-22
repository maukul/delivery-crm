<?php

use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use Tests\Support\Browser\BrowserAssertions;
use Tests\Support\Browser\DictionaryWalk;

const ADD_POSTAL_CODE = '[id="field-postal_codes-add"]';

/**
 * A settlement of Kyiv region without postal codes.
 */
function settlementWithoutCodes(): Settlement
{
    $kyiv = Region::factory()->create(['name' => ['uk' => 'Київська']]);

    return Settlement::factory()->inRegion($kyiv)->create(['name' => ['uk' => 'Бровари']]);
}

function postalCodeInput(int $index): string
{
    return "[id=\"field-postal_codes.{$index}.code\"]";
}

function primaryRadio(int $index): string
{
    return "[id=\"field-postal_codes.{$index}.code-primary\"]";
}

it('makes the first code primary when the primary one is removed', function () {
    $settlement = settlementWithoutCodes();

    $page = visit("/admin/geo/settlements/{$settlement->id}/edit");

    $page->click(ADD_POSTAL_CODE)
        ->type(postalCodeInput(0), '07400')
        ->click(ADD_POSTAL_CODE)
        ->type(postalCodeInput(1), '07401')
        ->assertChecked(primaryRadio(0))
        ->click(primaryRadio(1))
        ->assertChecked(primaryRadio(1))
        ->assertNotChecked(primaryRadio(0))
        ->click('[aria-label="Прибрати індекс 2"]')
        ->assertMissing(postalCodeInput(1))
        ->assertValue(postalCodeInput(0), '07400')
        ->assertChecked(primaryRadio(0))
        ->click('#content [data-action="save"]');
    DictionaryWalk::waitForPath($page, '/admin/geo/settlements');

    expect($settlement->postalCodes()->get()->map->only(['code', 'is_primary'])->all())
        ->toBe([['code' => '07400', 'is_primary' => true]]);

    BrowserAssertions::assertConsoleClean($page);
});

it('chooses the primary code with the keyboard', function () {
    $settlement = settlementWithoutCodes();

    $page = visit("/admin/geo/settlements/{$settlement->id}/edit");

    $page->click(ADD_POSTAL_CODE)
        ->type(postalCodeInput(0), '07400')
        ->click(ADD_POSTAL_CODE)
        ->type(postalCodeInput(1), '07401')
        ->keys(postalCodeInput(0), 'Tab');
    BrowserAssertions::waitUntil($page, "document.activeElement?.id === 'field-postal_codes.0.code-primary'");

    $page->keys(primaryRadio(0), 'ArrowDown')
        ->assertChecked(primaryRadio(1))
        ->assertNotChecked(primaryRadio(0));
});
