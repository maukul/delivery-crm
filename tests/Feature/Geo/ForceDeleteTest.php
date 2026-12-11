<?php

use App\Actions\Trash\ForceDeleteFromTrash;
use App\Exceptions\TrashActionDenied;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\SettlementAlias;
use App\Models\Geo\SettlementPostalCode;
use Tests\Fixtures\Models\Shipment;

it('keeps a settlement that another module refers to and names the references', function () {
    $settlement = Settlement::factory()->create();
    Shipment::factory()->count(2)->create(['settlement_id' => $settlement->id]);
    $settlement->delete();

    try {
        app(ForceDeleteFromTrash::class)->handle(Settlement::class, $settlement->id);
        $this->fail('The force delete was not denied.');
    } catch (TrashActionDenied $denied) {
        expect($denied->reason)->toBe(TrashActionDenied::HAS_REFERENCES)
            ->and($denied->details['counts'])->toBe(['fixture_shipments' => 2]);
    }

    expect(Settlement::withTrashed()->find($settlement->id))->not->toBeNull();
});

it('keeps a region that settlements in the trash still refer to', function () {
    $region = Region::factory()->create();
    Settlement::factory()->count(2)->inRegion($region)->create()->each->delete();
    $region->delete();

    expect(fn () => app(ForceDeleteFromTrash::class)->handle(Region::class, $region->id))
        ->toThrow(TrashActionDenied::class);
});

it('deletes a settlement for good with its alternative names and postal codes', function () {
    $settlement = Settlement::factory()->withAliases(1)->withPostalCodes(['07400', '07401'])->create();
    $settlement->delete();

    app(ForceDeleteFromTrash::class)->handle(Settlement::class, $settlement->id);

    expect(Settlement::withTrashed()->find($settlement->id))->toBeNull()
        ->and(SettlementAlias::query()->count())->toBe(0)
        ->and(SettlementPostalCode::query()->count())->toBe(0);
});
