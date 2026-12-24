<?php

use App\Actions\Geo\SaveSettlement;
use App\Exceptions\Geo\DuplicateSettlement;
use App\Models\Geo\District;
use App\Models\Geo\Settlement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->district = District::factory()->create();
    Settlement::factory()->inDistrict($this->district)->create(['name' => ['uk' => 'Гора']]);

    $this->place = [
        'country_id' => $this->district->region->country_id,
        'region_id' => $this->district->region_id,
        'district_id' => null,
    ];
});

/**
 * Insert a settlement past the application.
 *
 * @param  array<string, int|null>  $place
 */
function insertSettlement(array $place): void
{
    DB::table('settlements')->insert([
        ...$place,
        'name' => json_encode(['uk' => 'гора']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('leaves duplicates at different levels to the application, as the database accepts them', function () {
    insertSettlement($this->place);

    expect(Settlement::query()->count())->toBe(2);
});

it('rejects a duplicate at the same level in the database', function () {
    insertSettlement([...$this->place, 'district_id' => $this->district->id]);
})->throws(UniqueConstraintViolationException::class);

it('rejects a duplicate at another level when saving', function () {
    expect(fn () => app(SaveSettlement::class)->handle(null, ['name' => ['uk' => 'гора'], ...$this->place], [], []))
        ->toThrow(DuplicateSettlement::class);

    expect(Settlement::query()->count())->toBe(1);
});
