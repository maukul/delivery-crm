<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Support\Geo\CountryLock;
use App\Support\Geo\SettlementDuplicates;
use Illuminate\Support\Facades\DB;

/**
 * Ukraine with Kyiv and Lviv regions; Brovary and Boryspil districts of Kyiv.
 *
 * @return array<string, int|null>
 */
function duplicatesExample(): array
{
    $ukraine = Country::factory()->create(['code' => 'UA']);
    $kyiv = Region::factory()->for($ukraine)->create();
    $lviv = Region::factory()->for($ukraine)->create();

    return [
        'Київська' => $kyiv->id,
        'Львівська' => $lviv->id,
        'Броварський' => District::factory()->for($kyiv)->create()->id,
        'Бориспільський' => District::factory()->for($kyiv)->create()->id,
        'без' => null,
        'country' => $ukraine->id,
    ];
}

it('finds duplicates as in the uniqueness table', function (array $existing, array $new, bool $duplicate) {
    $place = duplicatesExample();
    $settlement = Settlement::factory()->create([
        'country_id' => $place['country'],
        'region_id' => $place[$existing[1]],
        'district_id' => $place[$existing[2]],
        'name' => ['uk' => $existing[0]],
    ]);

    $found = SettlementDuplicates::find($place['country'], $place[$new[1]], $place[$new[2]], $new[0]);

    expect($found?->id)->toBe($duplicate ? $settlement->id : null);
})->with([
    'other district' => [['Гора', 'Київська', 'Броварський'], ['Гора', 'Київська', 'Бориспільський'], false],
    'same district, other case and spaces' => [['Гора', 'Київська', 'Броварський'], [' гора ', 'Київська', 'Броварський'], true],
    'district against region without district' => [['Гора', 'Київська', 'Броварський'], ['Гора', 'Київська', 'без'], true],
    'region without district against the reverse' => [['Гора', 'Київська', 'без'], ['Гора', 'Київська', 'Броварський'], true],
    'other region' => [['Гора', 'Київська', 'без'], ['Гора', 'Львівська', 'без'], false],
    'country without region' => [['Київ', 'без', 'без'], ['Київ', 'без', 'без'], true],
    'country against region' => [['Київ', 'без', 'без'], ['Київ', 'Київська', 'без'], true],
    'region against country' => [['Київ', 'Київська', 'без'], ['Київ', 'без', 'без'], true],
]);

it('ignores the record itself, records in the trash and other countries', function () {
    $settlement = Settlement::factory()->create(['name' => ['uk' => 'Гора']]);
    $other = Settlement::factory()->create(['name' => ['uk' => 'Гора']]);
    $trashed = Settlement::factory()->create(['country_id' => $settlement->country_id, 'name' => ['uk' => 'Ліс']]);
    $trashed->delete();

    expect(SettlementDuplicates::find($settlement->country_id, null, null, 'Гора', exceptId: $settlement->id))->toBeNull()
        ->and(SettlementDuplicates::find($settlement->country_id, null, null, 'Ліс'))->toBeNull()
        ->and($other->country_id)->not->toBe($settlement->country_id);
});

it('compares names with apostrophes in any form', function () {
    $settlement = Settlement::factory()->create(['name' => ['uk' => "Прип'ять"]]);

    expect(SettlementDuplicates::find($settlement->country_id, null, null, 'ПРИПʼЯТЬ')?->id)->toBe($settlement->id);
});

it('holds one advisory lock per country until the transaction ends', function () {
    DB::transaction(fn () => CountryLock::forCountries(5, 3, 5));

    $locked = collect(DB::select("select objid from pg_locks where locktype = 'advisory' and classid = 3001 and pid = pg_backend_pid()"))
        ->pluck('objid')
        ->sort()
        ->values()
        ->all();

    expect($locked)->toBe([3, 5]);
});
