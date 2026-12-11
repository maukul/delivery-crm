<?php

use App\Exceptions\TrashActionDenied;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;
use Tests\Fixtures\Models\Shipment;

/**
 * Run the action and return the denial it raised.
 */
function trashDenial(Closure $action): TrashActionDenied
{
    try {
        $action();
    } catch (TrashActionDenied $denial) {
        return $denial;
    }

    throw new RuntimeException('The action was not denied.');
}

describe('moving to the trash', function () {
    it('is denied while the record has active children', function () {
        $country = Country::factory()->create();
        Region::factory()->for($country)->count(2)->create();

        $denial = trashDenial(fn () => $country->delete());

        expect($denial->reason)->toBe(TrashActionDenied::HAS_ACTIVE_CHILDREN)
            ->and($denial->details)->toBe(['counts' => ['fixture_regions' => 2]])
            ->and($country->fresh()->trashed())->toBeFalse();
    });

    it('is allowed once the children are in the trash', function () {
        $country = Country::factory()->create();
        Region::factory()->for($country)->count(2)->create()->each->delete();

        $country->delete();

        expect($country->fresh()->trashed())->toBeTrue();
    });
});

describe('restoring', function () {
    it('is denied while the parent is in the trash', function () {
        $country = Country::factory()->create(['name' => ['uk' => 'Україна']]);
        $region = Region::factory()->for($country)->create();
        $region->delete();
        $country->delete();

        $denial = trashDenial(fn () => $region->restore());

        expect($denial->reason)->toBe(TrashActionDenied::PARENT_TRASHED)
            ->and($denial->details)->toBe(['type' => 'fixture_countries', 'id' => $country->id, 'title' => 'Україна'])
            ->and($region->fresh()->trashed())->toBeTrue();

        $country->restore();
        $region->restore();

        expect($region->fresh()->trashed())->toBeFalse();
    });

    it('is denied when an active record has the same unique value', function () {
        $trashed = Country::factory()->create(['code' => 'UA']);
        $trashed->delete();
        $active = Country::factory()->create(['code' => 'UA']);

        $denial = trashDenial(fn () => $trashed->restore());

        expect($denial->reason)->toBe(TrashActionDenied::UNIQUE_CONFLICT)
            ->and($denial->details)->toBe(['fields' => ['code'], 'id' => $active->id])
            ->and($trashed->fresh()->trashed())->toBeTrue();
    });

    it('compares a composite unique key as a whole', function () {
        $country = Country::factory()->create();
        $trashed = Region::factory()->for($country)->create(['code' => 'KY']);
        $trashed->delete();
        $active = Region::factory()->for($country)->create(['code' => 'KY']);

        $denial = trashDenial(fn () => $trashed->restore());

        expect($denial->reason)->toBe(TrashActionDenied::UNIQUE_CONFLICT)
            ->and($denial->details)->toBe(['fields' => ['fixture_country_id', 'code'], 'id' => $active->id]);

        $elsewhere = Region::factory()->create(['code' => 'LV']);
        $elsewhere->delete();
        Region::factory()->for($country)->create(['code' => 'LV']);

        $elsewhere->restore();

        expect($elsewhere->fresh()->trashed())->toBeFalse();
    });

    it('lets a new record take the value of a record in the trash', function () {
        Country::factory()->create(['code' => 'UA'])->delete();

        expect(Country::factory()->create(['code' => 'UA'])->exists)->toBeTrue();
    });
});

describe('extra guards of a model', function () {
    /**
     * A fixture country whose own rules deny both trash actions.
     */
    function guardedCountry(int $id): Country
    {
        return (new class extends Country
        {
            protected $table = 'fixture_countries';

            protected function extraMoveToTrashGuards(): void
            {
                throw new TrashActionDenied('custom_move');
            }

            protected function extraRestoreGuards(): void
            {
                throw new TrashActionDenied('custom_restore');
            }
        })->newQuery()->withTrashed()->findOrFail($id);
    }

    it('run after the shared checks when moving to the trash', function () {
        $country = Country::factory()->create();
        Region::factory()->for($country)->create();

        expect(trashDenial(fn () => guardedCountry($country->id)->delete())->reason)
            ->toBe(TrashActionDenied::HAS_ACTIVE_CHILDREN);

        $country->regions()->each(fn (Region $region) => $region->delete());

        expect(trashDenial(fn () => guardedCountry($country->id)->delete())->reason)->toBe('custom_move')
            ->and($country->fresh()->trashed())->toBeFalse();
    });

    it('run after the shared checks when restoring', function () {
        $trashed = Country::factory()->create(['code' => 'UA']);
        $trashed->delete();
        $active = Country::factory()->create(['code' => 'UA']);

        expect(trashDenial(fn () => guardedCountry($trashed->id)->restore())->reason)
            ->toBe(TrashActionDenied::UNIQUE_CONFLICT);

        $active->delete();

        expect(trashDenial(fn () => guardedCountry($trashed->id)->restore())->reason)->toBe('custom_restore')
            ->and($trashed->fresh()->trashed())->toBeTrue();
    });

    it('do nothing unless a model defines them', function () {
        $country = Country::factory()->create();

        $country->delete();
        $country->restore();

        expect($country->fresh()->trashed())->toBeFalse();
    });
});

describe('deleting for good', function () {
    it('is denied while other records refer to the record', function () {
        $country = Country::factory()->create();
        Shipment::factory()->for($country)->count(2)->create();
        Region::factory()->for($country)->create()->delete();
        $country->delete();

        $denial = trashDenial(fn () => $country->forceDelete());

        expect($denial->reason)->toBe(TrashActionDenied::HAS_REFERENCES)
            ->and($denial->details)->toBe(['counts' => ['fixture_regions' => 1, 'fixture_shipments' => 2]])
            ->and(Country::withTrashed()->find($country->id))->not->toBeNull();
    });

    it('removes a record nothing refers to', function () {
        $country = Country::factory()->create();
        $country->delete();

        $country->forceDelete();

        expect(Country::withTrashed()->find($country->id))->toBeNull();
    });

    it('counts references the model reports on its own', function () {
        $id = Country::factory()->create()->id;
        $country = (new class extends Country
        {
            protected $table = 'fixture_countries';

            /**
             * @return array<string, int>
             */
            protected function extraReferences(): array
            {
                return ['custom' => 2];
            }
        })->newQuery()->findOrFail($id);
        $country->delete();

        $denial = trashDenial(fn () => $country->forceDelete());

        expect($denial->reason)->toBe(TrashActionDenied::HAS_REFERENCES)
            ->and($denial->details['counts'])->toHaveKey('custom', 2)
            ->and(Country::withTrashed()->find($id))->not->toBeNull();
    });
});
