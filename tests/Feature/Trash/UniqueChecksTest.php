<?php

use App\Actions\Trash\RestoreFromTrash;
use App\Exceptions\TrashActionDenied;
use Tests\Fixtures\Models\District;

it('denies restoring when a uniqueness check of the model finds an active duplicate', function () {
    $district = District::factory()->create(['name' => ['uk' => 'Броварський', 'ru' => 'Броварской', 'en' => 'Brovary']]);
    $district->delete();
    $active = District::factory()->create([
        'fixture_region_id' => $district->fixture_region_id,
        'name' => ['uk' => 'БРОВАРСЬКИЙ', 'ru' => 'Броварской', 'en' => 'Brovary'],
    ]);

    try {
        app(RestoreFromTrash::class)->handle(District::class, $district->id);
        $this->fail('The restore was not denied.');
    } catch (TrashActionDenied $denied) {
        expect($denied->reason)->toBe(TrashActionDenied::UNIQUE_CONFLICT)
            ->and($denied->details)->toBe(['fields' => ['name'], 'id' => $active->id]);
    }

    expect($district->fresh()->trashed())->toBeTrue();
});

it('restores when the check finds nothing', function () {
    $district = District::factory()->create();
    $district->delete();
    District::factory()->create(['name' => $district->name->toArray()]);

    app(RestoreFromTrash::class)->handle(District::class, $district->id);

    expect($district->fresh()->trashed())->toBeFalse();
});
