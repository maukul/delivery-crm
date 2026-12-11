<?php

use App\Actions\Geo\SaveSettlement;
use App\Actions\Trash\ForceDeleteFromTrash;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Models\Geo\Country;
use App\Models\Geo\Settlement;
use App\Models\Geo\SettlementAlias;
use App\Models\Geo\SettlementPostalCode;
use Illuminate\Validation\ValidationException;

/**
 * @param  list<string|null>  $aliases
 * @param  list<array{code: string, primary?: bool}>  $codes
 */
function saveSettlement(?Settlement $settlement, array $aliases = [], array $codes = [], array $attributes = []): Settlement
{
    $attributes = $settlement === null
        ? ['country_id' => Country::factory()->create()->id, 'name' => ['uk' => 'Бровари'], ...$attributes]
        : $attributes;

    return app(SaveSettlement::class)->handle($settlement, $attributes, $aliases, $codes);
}

/**
 * @return list<array{code: string, is_primary: bool}>
 */
function savedCodes(Settlement $settlement): array
{
    return $settlement->postalCodes()->get()->map->only('code', 'is_primary')->all();
}

it('saves alternative names and postal codes with the settlement', function () {
    $settlement = saveSettlement(null, ['Броварі', 'броварі', ''], [['code' => '07400'], ['code' => ' 07401 ']]);

    expect($settlement->aliases()->pluck('name')->all())->toBe(['Броварі'])
        ->and(savedCodes($settlement))->toBe([
            ['code' => '07400', 'is_primary' => true],
            ['code' => '07401', 'is_primary' => false],
        ]);
});

it('follows the primary postal code example step by step', function () {
    $settlement = saveSettlement(null, [], [['code' => '07400']]);
    saveSettlement($settlement, [], [['code' => '07400'], ['code' => '07401']]);
    expect(savedCodes($settlement)[0]['is_primary'])->toBeTrue();

    saveSettlement($settlement, [], [['code' => '07400'], ['code' => '07401', 'primary' => true]]);
    expect(collect(savedCodes($settlement))->firstWhere('is_primary', true)['code'])->toBe('07401');

    saveSettlement($settlement, [], [['code' => '07400']]);
    expect(savedCodes($settlement))->toBe([['code' => '07400', 'is_primary' => true]]);

    saveSettlement($settlement);
    expect(savedCodes($settlement))->toBe([]);
});

it('lets two settlements share a postal code', function () {
    $brovary = saveSettlement(null, [], [['code' => '07400']]);
    $trebukhiv = saveSettlement(null, [], [['code' => '07400']], ['country_id' => $brovary->country_id, 'name' => ['uk' => 'Требухів']]);

    expect(SettlementPostalCode::query()->where('code', '07400')->pluck('settlement_id')->sort()->values()->all())
        ->toBe([$brovary->id, $trebukhiv->id]);
});

it('rejects a duplicate settlement and saves nothing', function () {
    $settlement = saveSettlement(null);

    expect(fn () => saveSettlement(null, ['Інша'], [], ['country_id' => $settlement->country_id, 'name' => ['uk' => 'БРОВАРИ']]))
        ->toThrow(ValidationException::class);

    expect(Settlement::query()->count())->toBe(1)
        ->and(SettlementAlias::query()->count())->toBe(0);
});

it('keeps the parts in the trash and back, and deletes them for good', function () {
    $settlement = saveSettlement(null, ['Броварі'], [['code' => '07400'], ['code' => '07401', 'primary' => true]]);

    app(MoveToTrash::class)->handle(Settlement::class, $settlement->id);
    app(RestoreFromTrash::class)->handle(Settlement::class, $settlement->id);

    expect($settlement->aliases()->pluck('name')->all())->toBe(['Броварі'])
        ->and(collect(savedCodes($settlement))->firstWhere('is_primary', true)['code'])->toBe('07401');

    app(MoveToTrash::class)->handle(Settlement::class, $settlement->id);
    app(ForceDeleteFromTrash::class)->handle(Settlement::class, $settlement->id);

    expect(SettlementAlias::query()->count())->toBe(0)
        ->and(SettlementPostalCode::query()->where('code', '07400')->exists())->toBeFalse();
});
