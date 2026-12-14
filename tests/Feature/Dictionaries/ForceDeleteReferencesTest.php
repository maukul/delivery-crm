<?php

use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

it('keeps a record in the trash while other records refer to it', function (string $resource, Closure $create, string $references) {
    /** @var Model $record */
    $record = $create();
    $record->delete();

    $this->flushSession();
    $response = $this->delete("/admin/{$resource}/trash/{$record->getKey()}");

    assertToast($response, 'error', 'посилаються', $references);
    expect($record::onlyTrashed()->whereKey($record->getKey())->exists())->toBeTrue();
})->with([
    'a currency of a service in the trash' => ['currencies', function (): Model {
        $currency = Currency::factory()->create();
        Service::factory()->for($currency)->create()->delete();

        return $currency;
    }, 'послуги — 1'],
    'a service of a part in the trash' => ['services', function (): Model {
        $service = Service::factory()->create();
        DB::table('fixture_service_parts')->insert(['service_id' => $service->id, 'deleted_at' => now()]);

        return $service;
    }, 'fixture_service_parts — 1'],
    'a delivery type' => ['delivery-types', function (): Model {
        $type = DeliveryType::factory()->create();
        DB::table('fixture_dictionary_refs')->insert(['delivery_type_id' => $type->id]);

        return $type;
    }, 'fixture_dictionary_refs — 1'],
    'a cargo type' => ['cargo-types', function (): Model {
        $type = CargoType::factory()->create();
        DB::table('fixture_dictionary_refs')->insert(['cargo_type_id' => $type->id]);

        return $type;
    }, 'fixture_dictionary_refs — 1'],
]);
