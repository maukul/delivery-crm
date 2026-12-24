<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    app()->setLocale('uk');

    $this->ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $this->poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);
    $this->kyiv = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Київська']]);
    $this->lviv = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Львівська']]);
    $this->district = District::factory()->for($this->kyiv)->create(['name' => ['uk' => 'Броварський']]);
});

/**
 * Run the callback once, right after the first query whose SQL holds all the
 * parts: what another request committed at that moment.
 *
 * @param  list<string>  $parts
 */
function meanwhile(array $parts, Closure $callback): void
{
    $done = false;

    DB::listen(function (QueryExecuted $query) use ($parts, $callback, &$done): void {
        if ($done || array_any($parts, fn (string $part): bool => ! str_contains($query->sql, $part))) {
            return;
        }

        $done = true;
        $callback();
    });
}

/**
 * What another request committed while this one waited for the country.
 */
function whileWaitingForTheCountry(Closure $callback): void
{
    meanwhile(['pg_advisory_xact_lock'], $callback);
}

it('reports a record that another request created after the check at its field', function (string $resource, string $model, Closure $form, string $field, string $check = 'lower(name') {
    $data = $form->call($this);
    $count = $model::query()->count();
    meanwhile(['"'.(new $model)->getTable().'"', $check], fn () => $model::query()->create($data));

    $this->post("/admin/geo/{$resource}", $data)->assertSessionHasErrors($field)->assertRedirect();

    expect($model::query()->count())->toBe($count + 1);
})->with([
    'country' => ['countries', Country::class, fn () => ['name' => ['uk' => 'Чехія'], 'code' => 'CZ'], 'code', '"code" ='],
    'region' => ['regions', Region::class, fn () => ['name' => ['uk' => 'Одеська'], 'country_id' => $this->ukraine->id], 'name.uk'],
    'district' => ['districts', District::class, fn () => ['name' => ['uk' => 'Обухівський'], 'region_id' => $this->kyiv->id], 'name.uk'],
    'street type' => ['street-types', StreetType::class, fn () => ['name' => ['uk' => 'алея'], 'short_name' => ['uk' => 'ал.']], 'name.uk', 'lower(short_name'],
    'street' => ['streets', Street::class, fn () => ['name' => ['uk' => 'Садова'], 'settlement_id' => Settlement::factory()->create()->id, 'street_type_id' => null, 'postal_code' => null], 'name.uk'],
]);

it('reports a name that another request took after the check when a record is changed', function () {
    meanwhile(['"regions"', "->>'uk') = lower("], fn () => Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Одеська']]));

    $this->put("/admin/geo/regions/{$this->kyiv->id}", ['name' => ['uk' => 'Одеська'], 'country_id' => $this->ukraine->id])
        ->assertSessionHasErrors('name.uk');

    expect($this->kyiv->refresh()->name->get('uk'))->toBe('Київська');
});

it('rejects a settlement whose region or district moved while it waited', function (Closure $move, Closure $place, string $field) {
    whileWaitingForTheCountry(fn () => $move->call($this));

    $this->post('/admin/geo/settlements', ['name' => ['uk' => 'Гора'], 'country_id' => $this->ukraine->id, ...$place->call($this)])
        ->assertSessionHasErrors($field);

    expect(Settlement::query()->count())->toBe(0);
})->with([
    'region to another country' => [fn () => $this->kyiv->update(['country_id' => $this->poland->id]), fn () => ['region_id' => $this->kyiv->id], 'region_id'],
    'district to another region' => [fn () => $this->district->update(['region_id' => $this->lviv->id]), fn () => ['region_id' => $this->kyiv->id, 'district_id' => $this->district->id], 'district_id'],
]);

it('saves a settlement at the place of the form after another request moved it', function () {
    $settlement = Settlement::factory()->inDistrict($this->district)->create(['name' => ['uk' => 'Гора']]);
    whileWaitingForTheCountry(fn () => Settlement::query()->findOrFail($settlement->id)->update(['region_id' => $this->lviv->id, 'district_id' => null]));

    $this->put("/admin/geo/settlements/{$settlement->id}", [
        'name' => ['uk' => 'Гора'],
        'country_id' => $this->ukraine->id,
        'region_id' => $this->kyiv->id,
        'district_id' => $this->district->id,
    ])->assertSessionHasNoErrors();

    expect($settlement->refresh())->region_id->toBe($this->kyiv->id)->district_id->toBe($this->district->id);
});

it('asks to confirm again when another request moved the record that is saved', function () {
    Settlement::factory()->inDistrict($this->district)->create();
    whileWaitingForTheCountry(function () {
        $this->district->update(['region_id' => $this->lviv->id]);
        Settlement::query()->update(['region_id' => $this->lviv->id]);
    });

    $this->put("/admin/geo/districts/{$this->district->id}", ['name' => ['uk' => 'Броварський'], 'region_id' => $this->kyiv->id])
        ->assertSessionHasErrors('transfer');
});

it('locks the country its new region has just moved to', function () {
    whileWaitingForTheCountry(fn () => $this->lviv->update(['country_id' => $this->poland->id]));
    $locked = [];
    DB::listen(function (QueryExecuted $query) use (&$locked): void {
        if (str_contains($query->sql, 'pg_advisory_xact_lock')) {
            $locked[] = $query->bindings[1];
        }
    });

    $this->put("/admin/geo/districts/{$this->district->id}", ['name' => ['uk' => 'Броварський'], 'region_id' => $this->lviv->id])
        ->assertSessionHasNoErrors();

    expect($locked)->toBe([$this->ukraine->id, $this->poland->id]);
});
