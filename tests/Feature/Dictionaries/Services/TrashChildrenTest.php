<?php

use App\Exceptions\TrashActionDenied;
use App\Models\Service;
use Tests\Fixtures\Models\ServicePart;
use Tests\Fixtures\Models\ServiceWithParts;

it('stays out of the trash while it has active children', function () {
    $service = ServiceWithParts::query()->findOrFail(Service::factory()->create()->id);
    ServicePart::query()->create(['service_id' => $service->id]);

    $denial = trashDenial(fn () => $service->delete());

    expect($denial->reason)->toBe(TrashActionDenied::HAS_ACTIVE_CHILDREN)
        ->and($denial->details['counts'])->toBe(['fixture_service_parts' => 1])
        ->and($service->fresh()->trashed())->toBeFalse();
});

it('goes to the trash once its children are in the trash', function () {
    $service = ServiceWithParts::query()->findOrFail(Service::factory()->create()->id);
    ServicePart::query()->create(['service_id' => $service->id])->delete();

    $service->delete();

    expect($service->fresh()->trashed())->toBeTrue();
});
