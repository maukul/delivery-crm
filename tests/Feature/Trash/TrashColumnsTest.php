<?php

use App\Support\Database\TrashColumns;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;

/**
 * @return array<string, string>
 */
function indexDefinitions(string $table): array
{
    return collect(DB::select('select indexname, indexdef from pg_indexes where tablename = ?', [$table]))
        ->pluck('indexdef', 'indexname')
        ->all();
}

it('indexes the trash listing of every fixture entity', function (string $table) {
    $indexes = indexDefinitions($table);

    expect($indexes)->toHaveKey("{$table}_deleted_at_trash")
        ->and($indexes["{$table}_deleted_at_trash"])
        ->toContain('deleted_at DESC, id DESC')
        ->toContain('WHERE (deleted_at IS NOT NULL)');
})->with(['fixture_countries', 'fixture_regions', 'fixture_districts']);

it('keeps codes unique among active records only', function (string $table, string $index, string $columns) {
    expect(indexDefinitions($table)[$index])
        ->toStartWith("CREATE UNIQUE INDEX {$index}")
        ->toContain("({$columns}) WHERE (deleted_at IS NULL)");
})->with([
    'countries' => ['fixture_countries', 'fixture_countries_code_active_unique', 'code'],
    'regions' => ['fixture_regions', 'fixture_regions_fixture_country_id_code_active_unique', 'fixture_country_id, code'],
]);

it('allows a new record with the code of a record in the trash', function () {
    Country::factory()->create(['code' => 'UA'])->delete();

    Country::factory()->create(['code' => 'UA']);

    expect(Country::withTrashed()->where('code', 'UA')->count())->toBe(2)
        ->and(Country::where('code', 'UA')->count())->toBe(1);
});

it('rejects a second active record with the same code', function () {
    Country::factory()->create(['code' => 'UA']);

    expect(fn () => Country::factory()->create(['code' => 'UA']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('compares a composite key as a whole', function () {
    $region = Region::factory()->create(['code' => 'KY']);

    Region::factory()->create(['code' => 'KY']);

    expect(fn () => Region::factory()->create(['fixture_country_id' => $region->fixture_country_id, 'code' => 'KY']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('shortens trash index names the database would truncate', function () {
    $name = TrashColumns::indexName(str_repeat('long_table_name_', 4), ['first_column', 'second_column'], 'active_unique');

    expect(strlen($name))->toBe(63)->and($name)->toMatch('/_[0-9a-f]{8}$/');
});

it('rejects identifiers that are not plain names', function (Closure $call) {
    expect($call)->toThrow(InvalidArgumentException::class);
})->with([
    'table' => fn () => TrashColumns::constrain('fixture_countries; drop table x'),
    'column' => fn () => TrashColumns::uniqueWhileActive('fixture_countries', ['code) or (true']),
    'no columns' => fn () => TrashColumns::uniqueWhileActive('fixture_countries', []),
]);

it('keeps an expression unique among active records with an extra condition', function () {
    TrashColumns::uniqueExpressionWhileActive('fixture_districts', ['fixture_region_id', "lower(name->>'uk')"], 'fixture_region_id IS NOT NULL');
    $district = District::factory()->create(['name' => ['uk' => 'Броварський', 'ru' => 'Броварской', 'en' => 'Brovary']]);
    $attributes = ['fixture_region_id' => $district->fixture_region_id, 'name' => ['uk' => 'БРОВАРСЬКИЙ', 'ru' => 'Б', 'en' => 'B']];

    expect(indexDefinitions('fixture_districts')['fixture_districts_fixture_region_id_name_uk_active_unique'])
        ->toContain('WHERE ((deleted_at IS NULL) AND (fixture_region_id IS NOT NULL))')
        ->and(fn () => DB::transaction(fn () => District::factory()->create($attributes)))->toThrow(UniqueConstraintViolationException::class);

    $district->delete();

    expect(District::factory()->create($attributes)->exists)->toBeTrue();
});

it('treats empty values as equal when asked to', function (bool $nullsNotDistinct, int $expected) {
    Schema::create('fixture_pairs', function (Blueprint $table) {
        $table->id();
        $table->integer('first');
        $table->integer('second')->nullable();
        TrashColumns::add($table);
    });
    TrashColumns::uniqueExpressionWhileActive('fixture_pairs', ['first', 'second'], nullsNotDistinct: $nullsNotDistinct);

    DB::table('fixture_pairs')->insert(['first' => 1]);

    try {
        DB::transaction(fn () => DB::table('fixture_pairs')->insert(['first' => 1]));
    } catch (UniqueConstraintViolationException) {
    }

    expect(DB::table('fixture_pairs')->count())->toBe($expected);
})->with([
    'nulls not distinct' => [true, 1],
    'nulls distinct' => [false, 2],
]);

it('rejects expressions and conditions outside the allowed patterns', function (Closure $call) {
    expect($call)->toThrow(InvalidArgumentException::class);
})->with([
    'no expressions' => fn () => TrashColumns::uniqueExpressionWhileActive('fixture_districts', []),
    'function' => fn () => TrashColumns::uniqueExpressionWhileActive('fixture_districts', ['upper(name)']),
    'injection' => fn () => TrashColumns::uniqueExpressionWhileActive('fixture_districts', ["lower(name->>'uk')); drop table x; --"]),
    'condition' => fn () => TrashColumns::uniqueExpressionWhileActive('fixture_districts', ['name'], 'true OR 1 = 1'),
]);
