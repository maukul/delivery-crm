<?php

use App\Support\Database\ReferenceInspector;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;
use Tests\Fixtures\Models\Shipment;

it('finds every foreign key that points to a table', function () {
    $keys = (new ReferenceInspector)->foreignKeysTo('fixture_countries');

    expect(collect($keys)->pluck('table')->sort()->values()->all())
        ->toBe(['fixture_regions', 'fixture_shipments'])
        ->and(collect($keys)->firstWhere('table', 'fixture_shipments'))
        ->toBe(['table' => 'fixture_shipments', 'columns' => ['fixture_country_id' => 'id']]);
});

it('finds foreign keys whatever their delete rule', function () {
    DB::statement('create table fixture_links (id bigserial primary key, fixture_country_id bigint references fixture_countries on delete cascade)');

    $tables = collect((new ReferenceInspector)->foreignKeysTo('fixture_countries'))->pluck('table');

    expect($tables)->toContain('fixture_links');
});

it('counts records that refer to a model, including those in the trash', function () {
    $country = Country::factory()->create();
    Region::factory()->for($country)->create();
    Region::factory()->for($country)->create()->delete();
    Shipment::factory()->for($country)->create();
    Region::factory()->create();

    expect((new ReferenceInspector)->references($country))
        ->toBe(['fixture_regions' => 2, 'fixture_shipments' => 1]);
});

it('counts references from every table that points to the model', function () {
    $region = Region::factory()->create();
    District::factory()->for($region)->count(3)->create();
    Shipment::factory()->forRegion($region)->create();

    expect((new ReferenceInspector)->references($region))
        ->toBe(['fixture_districts' => 3, 'fixture_shipments' => 1]);
});

it('reports nothing for a model without references', function () {
    expect((new ReferenceInspector)->references(Country::factory()->create()))->toBe([]);
});

it('reads the foreign key list from the catalog once per process', function () {
    $inspector = new ReferenceInspector;
    $catalogQueries = 0;

    DB::listen(function (QueryExecuted $query) use (&$catalogQueries) {
        if (str_contains($query->sql, 'pg_constraint')) {
            $catalogQueries++;
        }
    });

    $inspector->references(Country::factory()->create());
    $inspector->references(Country::factory()->create());

    expect($catalogQueries)->toBe(1);
});

it('shares one inspector through the container', function () {
    expect(app(ReferenceInspector::class))->toBe(app(ReferenceInspector::class));
});
