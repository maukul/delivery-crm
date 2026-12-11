<?php

use App\Support\Geo\GeoAbilities;

it('names every action on a resource under the geo prefix', function () {
    expect(GeoAbilities::for('countries'))->toBe([
        'view' => 'geo.countries.view',
        'create' => 'geo.countries.create',
        'update' => 'geo.countries.update',
        'delete' => 'geo.countries.delete',
        'trash' => 'geo.countries.trash',
        'restore' => 'geo.countries.restore',
        'force-delete' => 'geo.countries.force-delete',
    ]);
});

it('lists 43 distinct permissions with quick create among them', function () {
    $all = GeoAbilities::all();

    expect($all)->toHaveCount(43)
        ->and(array_unique($all))->toHaveCount(43)
        ->and($all)->toContain('geo.settlements.quick-create', 'geo.street-types.force-delete');
});
