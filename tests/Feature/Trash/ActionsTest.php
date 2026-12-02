<?php

use App\Actions\Trash\ForceDeleteFromTrash;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Exceptions\TrashActionDenied;
use App\Support\Database\ReferenceInspector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Shipment;

it('moves an active record to the trash', function () {
    $country = Country::factory()->create();

    $moved = app(MoveToTrash::class)->handle(Country::class, $country->id);

    expect($moved->trashed())->toBeTrue()
        ->and($country->fresh()->trashed())->toBeTrue();
});

it('restores a record in the trash', function () {
    $country = Country::factory()->create();
    $country->delete();

    $restored = app(RestoreFromTrash::class)->handle(Country::class, $country->id);

    expect($restored->trashed())->toBeFalse()
        ->and($country->fresh()->trashed())->toBeFalse();
});

it('removes a record in the trash for good', function () {
    $country = Country::factory()->create();
    $country->delete();

    app(ForceDeleteFromTrash::class)->handle(Country::class, $country->id);

    expect(Country::withTrashed()->find($country->id))->toBeNull();
});

it('denies a restore when a duplicate appears after the check', function () {
    $country = Country::factory()->create(['code' => 'UA']);
    $country->delete();

    Country::restoring(function () {
        DB::table('fixture_countries')->insert([
            'code' => 'UA',
            'name' => '{"uk": "Інша"}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    expect(fn () => app(RestoreFromTrash::class)->handle(Country::class, $country->id))
        ->toThrow(function (TrashActionDenied $denial) {
            expect($denial->reason)->toBe(TrashActionDenied::UNIQUE_CONFLICT)
                ->and($denial->details['fields'])->toBe(['code']);
        });

    expect(Country::withTrashed()->find($country->id)->trashed())->toBeTrue();
});

it('denies removal when only the database sees a reference', function () {
    app()->instance(ReferenceInspector::class, new class extends ReferenceInspector
    {
        public function references(Model $model): array
        {
            return [];
        }
    });

    $country = Country::factory()->create();
    Shipment::factory()->for($country)->create();
    $country->delete();

    expect(fn () => app(ForceDeleteFromTrash::class)->handle(Country::class, $country->id))
        ->toThrow(function (TrashActionDenied $denial) {
            expect($denial->reason)->toBe(TrashActionDenied::HAS_REFERENCES)
                ->and($denial->details['counts'])->toHaveKey('fixture_shipments');
        });

    expect(Country::withTrashed()->find($country->id))->not->toBeNull();
});

it('does not find a record in the wrong state', function (Closure $action) {
    $active = Country::factory()->create();
    $trashed = Country::factory()->create();
    $trashed->delete();

    expect(fn () => $action($active->id, $trashed->id))->toThrow(ModelNotFoundException::class);
})->with([
    'move a trashed record' => fn () => fn (int $active, int $trashed) => app(MoveToTrash::class)->handle(Country::class, $trashed),
    'restore an active record' => fn () => fn (int $active) => app(RestoreFromTrash::class)->handle(Country::class, $active),
    'remove an active record' => fn () => fn (int $active) => app(ForceDeleteFromTrash::class)->handle(Country::class, $active),
]);
