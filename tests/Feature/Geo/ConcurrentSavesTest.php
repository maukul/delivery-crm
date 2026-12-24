<?php

use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Database\Eloquent\Model;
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

/**
 * Another request moves the record to the trash right after this one has
 * checked that the record is active, with a query that holds the text.
 */
function trashedAfterTheCheck(Model $record, string $query): void
{
    meanwhile([$query, "from \"{$record->getTable()}\"", '"deleted_at" is null'], fn () => app(MoveToTrash::class)->handle($record::class, $record->getKey()));
}

it('does not create a record under a parent that went to the trash after the check', function (string $resource, string $model, string $field, Closure $parent, Closure $fields) {
    /** @var Model $record */
    $record = $parent->call($this);
    $data = ['name' => ['uk' => 'Нова'], $field => $record->getKey(), ...$fields->call($this)];
    trashedAfterTheCheck($record, 'count(*) as "aggregate"');

    $this->post("/admin/geo/{$resource}", $data)->assertSessionHasErrors([$field => 'Вибраний запис недоступний.']);

    expect($model::query()->where('name->uk', 'Нова')->exists())->toBeFalse();
})->with([
    'region in a country' => ['regions', Region::class, 'country_id', fn () => $this->poland, fn () => []],
    'district in a region' => ['districts', District::class, 'region_id', fn () => $this->lviv, fn () => []],
    'settlement in a country' => ['settlements', Settlement::class, 'country_id', fn () => $this->poland, fn () => []],
    'settlement in a region' => ['settlements', Settlement::class, 'region_id', fn () => $this->lviv, fn () => ['country_id' => $this->ukraine->id]],
    'settlement in a district' => ['settlements', Settlement::class, 'district_id', fn () => $this->district, fn () => ['country_id' => $this->ukraine->id, 'region_id' => $this->kyiv->id]],
    'street in a settlement' => ['streets', Street::class, 'settlement_id', fn () => Settlement::factory()->create(), fn () => []],
    'street of a type' => ['streets', Street::class, 'street_type_id', fn () => StreetType::factory()->create(), fn () => ['settlement_id' => Settlement::factory()->create()->id]],
]);

it('does not move a record to a parent that went to the trash after the check', function (string $resource, Closure $build, string $field, Closure $parent) {
    /** @var Model $record */
    $record = $build->call($this);
    /** @var Model $newParent */
    $newParent = $parent->call($this);
    $current = $record->getAttribute($field);
    trashedAfterTheCheck($newParent, 'count(*) as "aggregate"');

    $this->put("/admin/geo/{$resource}/{$record->getKey()}", [
        ...$record->only(['country_id', 'region_id', 'settlement_id']),
        'name' => ['uk' => 'Нова'],
        $field => $newParent->getKey(),
    ])->assertSessionHasErrors([$field => 'Вибраний запис недоступний.']);

    expect($record->fresh())->getAttribute($field)->toBe($current);
})->with([
    'region' => ['regions', fn () => Region::factory()->for($this->ukraine)->create(), 'country_id', fn () => $this->poland],
    'district' => ['districts', fn () => $this->district, 'region_id', fn () => $this->lviv],
    'settlement' => ['settlements', fn () => Settlement::factory()->for($this->ukraine)->create(), 'region_id', fn () => $this->lviv],
    'street to a settlement' => ['streets', fn () => Street::factory()->create(), 'settlement_id', fn () => Settlement::factory()->create()],
    'street to a type' => ['streets', fn () => Street::factory()->create(), 'street_type_id', fn () => StreetType::factory()->create()],
]);

it('does not save a record that went to the trash after the form was checked', function (string $resource, Closure $build, array $fields = []) {
    /** @var Model $record */
    $record = $build->call($this);
    trashedAfterTheCheck($record, 'select *');

    $this->put("/admin/geo/{$resource}/{$record->getKey()}", [
        ...$record->only(['country_id', 'region_id', 'settlement_id']),
        'name' => ['uk' => 'Нова'],
        ...$fields,
    ])->assertNotFound();

    expect($record->fresh())->trashed()->toBeTrue()->getAttribute('name')->get('uk')->not->toBe('Нова');
})->with([
    'country' => ['countries', fn () => $this->poland, ['code' => 'PL']],
    'region' => ['regions', fn () => $this->lviv],
    'district' => ['districts', fn () => $this->district],
    'settlement' => ['settlements', fn () => Settlement::factory()->for($this->ukraine)->create()],
    'street type' => ['street-types', fn () => StreetType::factory()->create(), ['short_name' => ['uk' => 'нов.']]],
    'street' => ['streets', fn () => Street::factory()->create()],
]);

it('keeps parents from going to the trash until the record is saved', function () {
    $locked = [];
    DB::listen(function (QueryExecuted $query) use (&$locked): void {
        if (str_contains($query->sql, 'for key share')) {
            $locked[] = [preg_match('/from "(\w+)"/', $query->sql, $match) === 1 ? $match[1] : null, $query->bindings[0]];
        }
    });

    $this->post('/admin/geo/settlements', [
        'name' => ['uk' => 'Гора'],
        'country_id' => $this->ukraine->id,
        'region_id' => $this->kyiv->id,
        'district_id' => $this->district->id,
    ])->assertSessionHasNoErrors();

    expect($locked)->toBe([['countries', $this->ukraine->id], ['regions', $this->kyiv->id], ['districts', $this->district->id]]);
});

it('keeps parents from going to the trash until the record returns from it', function () {
    $settlement = Settlement::factory()->inDistrict($this->district)->create();
    $settlement->delete();
    $locked = [];
    DB::listen(function (QueryExecuted $query) use (&$locked): void {
        if (str_contains($query->sql, 'for key share') && preg_match('/from "(\w+)"/', $query->sql, $match) === 1) {
            $locked[] = $match[1];
        }
    });

    app(RestoreFromTrash::class)->handle(Settlement::class, $settlement->id);

    expect($locked)->toEqualCanonicalizing(['countries', 'regions', 'districts']);
});

it('saves a street in the settlement of the form after another request moved it', function () {
    $street = Street::factory()->create();
    $other = Settlement::factory()->create();
    meanwhile(['from "streets"', 'select *'], fn () => Street::query()->findOrFail($street->id)->update(['settlement_id' => $other->id]));

    $this->put("/admin/geo/streets/{$street->id}", ['name' => ['uk' => 'Нова'], 'settlement_id' => $street->settlement_id])
        ->assertSessionHasNoErrors();

    expect($street->fresh()->settlement_id)->toBe($street->settlement_id);
});

it('rejects a settlement that another request created while this one waited', function () {
    $place = ['country_id' => $this->ukraine->id, 'region_id' => $this->kyiv->id];
    whileWaitingForTheCountry(fn () => Settlement::factory()->inRegion($this->kyiv)->create(['name' => ['uk' => 'Гора']]));

    $this->post('/admin/geo/settlements', ['name' => ['uk' => 'Гора'], ...$place])->assertSessionHasErrors('name.uk');
});

it('offers the settlement that another request created while the quick form waited', function () {
    $created = null;
    whileWaitingForTheCountry(function () use (&$created): void {
        $created = Settlement::factory()->inRegion($this->kyiv)->create(['name' => ['uk' => 'Гора']])->id;
    });

    $response = $this->postJson('/admin/geo/lookup/settlements', ['name' => ['uk' => 'Гора'], 'country_id' => $this->ukraine->id, 'region_id' => $this->kyiv->id])
        ->assertUnprocessable();

    expect($created)->not->toBeNull()->and($response->json('duplicate.id'))->toBe($created);
});
