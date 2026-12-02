<?php

use Tests\Fixtures\Models\Country;

it('gives each trash action its own ability', function () {
    $abilities = Country::trashAbilities('countries');

    expect($abilities)->toBe([
        'delete' => 'countries.delete',
        'trash' => 'countries.trash',
        'restore' => 'countries.restore',
        'force-delete' => 'countries.force-delete',
    ])->and(array_unique($abilities))->toHaveCount(4);
});
