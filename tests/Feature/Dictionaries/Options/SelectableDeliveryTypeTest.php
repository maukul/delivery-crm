<?php

use App\Models\DeliveryType;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Http\ShipmentRequest;
use Tests\Fixtures\Models\Shipment;

beforeEach(function () {
    app()->setLocale('uk');

    adminTestRoutes(function () {
        Route::post('test-shipments', fn (ShipmentRequest $request) => Shipment::factory()->create($request->validated()));
        Route::put('test-shipments/{shipment}', fn (ShipmentRequest $request, Shipment $shipment) => tap($shipment)->update($request->validated()));
    });

    $this->cash = DeliveryType::factory()->create(['code' => 'COD']);
    $this->locker = DeliveryType::factory()->create(['code' => 'PL']);
    $this->locker->delete();
});

it('saves an active delivery type', function () {
    $this->post('/admin/test-shipments', ['delivery_type_id' => $this->cash->id])->assertSessionHasNoErrors();

    expect(Shipment::query()->value('delivery_type_id'))->toBe($this->cash->id);
});

it('rejects a delivery type in the trash chosen for the first time', function () {
    $shipment = Shipment::factory()->create(['delivery_type_id' => $this->cash->id]);

    $this->post('/admin/test-shipments', ['delivery_type_id' => $this->locker->id])
        ->assertSessionHasErrors(['delivery_type_id' => 'Вибраний запис недоступний.']);
    $this->put("/admin/test-shipments/{$shipment->id}", ['delivery_type_id' => $this->locker->id])
        ->assertSessionHasErrors('delivery_type_id');

    expect($shipment->fresh()->delivery_type_id)->toBe($this->cash->id);
});

it('keeps a delivery type in the trash the shipment already has', function () {
    $shipment = Shipment::factory()->create(['delivery_type_id' => $this->locker->id]);

    $this->put("/admin/test-shipments/{$shipment->id}", ['delivery_type_id' => $this->locker->id])->assertSessionHasNoErrors();

    expect($shipment->fresh()->deliveryType->optionLabel())->toStartWith('PL — ');
});

it('rejects a delivery type that does not exist', function () {
    $shipment = Shipment::factory()->create(['delivery_type_id' => $this->cash->id]);
    $missing = $this->locker->id + 1000;

    $this->post('/admin/test-shipments', ['delivery_type_id' => $missing])->assertSessionHasErrors('delivery_type_id');
    $this->put("/admin/test-shipments/{$shipment->id}", ['delivery_type_id' => $missing])->assertSessionHasErrors('delivery_type_id');
});
