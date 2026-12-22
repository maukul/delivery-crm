<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Support\Facades\DB;

/**
 * Every reference book with its model.
 *
 * @return array<string, array{string, class-string}>
 */
function searchedGeoResources(): array
{
    return [
        'countries' => ['countries', Country::class],
        'regions' => ['regions', Region::class],
        'districts' => ['districts', District::class],
        'settlements' => ['settlements', Settlement::class],
        'street types' => ['street-types', StreetType::class],
        'streets' => ['streets', Street::class],
    ];
}

it('finds a name by any apostrophe on the list and in the trash', function (string $resource, string $model, string $apostrophe) {
    $record = $model::factory()->create(['name' => ['uk' => 'Кам’янець', 'en' => 'Sknyliv']]);
    $model::factory()->create(['name' => ['uk' => 'Sknyliv', 'en' => 'Кам’янець']]);
    $query = http_build_query(['search' => "Кам{$apostrophe}ян"]);

    $list = $this->get("/admin/geo/{$resource}?{$query}")->assertOk();

    expect(array_column($list->inertiaProps('items.data'), 'id'))->toBe([$record->id])
        ->and($list->inertiaProps('otherLocaleCounts.en'))->toBe(1);

    $record->delete();
    $trash = $this->get("/admin/geo/{$resource}/trash?{$query}")->assertOk();

    expect(array_column($trash->inertiaProps('items.data'), 'id'))->toBe([$record->id]);
})->with(searchedGeoResources())->with(['typewriter' => "'", 'modifier letter' => 'ʼ', 'typographic' => '’']);

it('opens the trash with the same number of queries for one record and for many', function (string $resource, Closure $trashed) {
    $countQueries = function () use ($resource): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get("/admin/geo/{$resource}/trash")->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $trashed();
    $this->get("/admin/geo/{$resource}/trash")->assertOk();
    $one = $countQueries();

    foreach (range(1, 4) as $ignored) {
        $trashed();
    }

    expect($countQueries())->toBe($one)
        ->and($this->get("/admin/geo/{$resource}/trash")->inertiaProps('items.data'))->toHaveCount(5);
})->with([
    'settlements' => ['settlements', fn () => Settlement::factory()->inDistrict()->create()->delete()],
    'streets' => ['streets', fn () => Street::factory()->create(['street_type_id' => StreetType::factory()])->delete()],
]);
