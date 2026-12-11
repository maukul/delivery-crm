<?php

use App\Models\Geo\SettlementPostalCode;
use App\Support\Geo\SettlementParts;
use App\Support\Translations\Translations;

/**
 * @param  list<array{code: string, primary: bool, position: int}>  $parts
 * @return list<SettlementPostalCode>
 */
function savedPostalCodes(array $parts): array
{
    return array_map(fn (array $part) => new SettlementPostalCode([
        'code' => $part['code'],
        'is_primary' => $part['primary'],
        'position' => $part['position'],
    ]), $parts);
}

/**
 * @param  list<array{code: string, primary: bool, position: int}>  $parts
 */
function primaryPostalCode(array $parts): ?string
{
    return collect($parts)->firstWhere('primary', true)['code'] ?? null;
}

it('keeps alternative names as in the example', function () {
    $name = Translations::from(['uk' => 'Дніпро', 'ru' => 'Днепр-город', 'en' => 'Dnipro']);

    expect(SettlementParts::aliases(['Днепр', 'Днепропетровск', '', null, ' днепр ', 'Дніпро', 'dnipro'], $name))
        ->toBe(['Днепр', 'Днепропетровск']);
});

it('trims alternative names and unifies apostrophes before comparing them', function () {
    $name = Translations::from(['uk' => 'Прип’ять']);

    expect(SettlementParts::aliases(["  Прип'ять ", 'Припять', 'Припʼять-2', "Прип'ять-2"], $name))
        ->toBe(['Припять', 'Прип’ять-2']);
});

it('picks the primary postal code as in the example', function () {
    $first = SettlementParts::postalCodes([['code' => '07400']], []);
    expect(primaryPostalCode($first))->toBe('07400');

    $added = SettlementParts::postalCodes([['code' => '07400'], ['code' => '07401']], savedPostalCodes($first));
    expect(primaryPostalCode($added))->toBe('07400');

    $marked = SettlementParts::postalCodes([['code' => '07400', 'primary' => true], ['code' => '07401', 'primary' => true]], savedPostalCodes($added));
    expect(primaryPostalCode($marked))->toBe('07401');

    $removed = SettlementParts::postalCodes([['code' => '07400', 'primary' => false]], savedPostalCodes($marked));
    expect(primaryPostalCode($removed))->toBe('07400');

    expect(SettlementParts::postalCodes([], savedPostalCodes($removed)))->toBe([]);
});

it('drops empty and repeated postal codes after normalizing them', function () {
    expect(SettlementParts::postalCodes([['code' => ' 07400 '], ['code' => ''], ['code' => '07400'], ['code' => 'sw1a 1aa']], []))
        ->toBe([
            ['code' => '07400', 'primary' => true, 'position' => 1],
            ['code' => 'SW1A 1AA', 'primary' => false, 'position' => 2],
        ]);
});

it('keeps saved postal codes before new ones and makes the first remaining one primary', function () {
    $saved = savedPostalCodes([
        ['code' => '07400', 'primary' => true, 'position' => 1],
        ['code' => '07401', 'primary' => false, 'position' => 2],
        ['code' => '07402', 'primary' => false, 'position' => 3],
    ]);

    expect(SettlementParts::postalCodes([['code' => '07409'], ['code' => '07402'], ['code' => '07401']], $saved))
        ->toBe([
            ['code' => '07401', 'primary' => true, 'position' => 1],
            ['code' => '07402', 'primary' => false, 'position' => 2],
            ['code' => '07409', 'primary' => false, 'position' => 3],
        ]);
});

it('takes a primary mark sent by a form as text', function () {
    expect(primaryPostalCode(SettlementParts::postalCodes([['code' => '07400'], ['code' => '07401', 'primary' => '1']], [])))->toBe('07401');
});
