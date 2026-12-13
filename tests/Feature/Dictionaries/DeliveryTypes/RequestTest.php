<?php

use App\Models\DeliveryType;

it('keeps the code in capital letters without the spaces around it', function (string $code) {
    $this->post('/admin/delivery-types', ['name' => ['uk' => 'Накладений платіж'], 'code' => $code])
        ->assertRedirect('/admin/delivery-types');

    expect(DeliveryType::query()->sole()->code)->toBe('COD');
})->with(['cod', ' COD ']);

it('rejects a code out of the format', function (mixed $code) {
    $this->from('/admin/delivery-types/create')
        ->post('/admin/delivery-types', ['name' => ['uk' => 'Тип'], 'code' => $code])
        ->assertSessionHasErrors('code');

    expect(DeliveryType::query()->count())->toBe(0);
})->with(['C', '1PL', 'CO-D', 'КОД', str_repeat('A', 11), '', null]);

it('accepts a code of two to ten capital letters and digits', function (string $code) {
    $this->post('/admin/delivery-types', ['name' => ['uk' => 'Тип'], 'code' => $code])
        ->assertSessionHasNoErrors();
})->with(['PL', 'DDT', 'A123456789']);

it('rejects a code that an active delivery type already has', function () {
    DeliveryType::factory()->create(['code' => 'COD']);

    $this->post('/admin/delivery-types', ['name' => ['uk' => 'Тип'], 'code' => 'cod'])
        ->assertSessionHasErrors('code');
});

it('refuses to change the code of a saved delivery type', function () {
    $type = DeliveryType::factory()->create(['code' => 'COD']);

    $this->put("/admin/delivery-types/{$type->id}", ['name' => ['uk' => 'Тип'], 'code' => 'PL'])
        ->assertSessionHasErrors(['code' => 'Код не можна змінити після створення.']);

    $this->put("/admin/delivery-types/{$type->id}", ['name' => ['uk' => 'Накладений платіж'], 'code' => 'cod'])
        ->assertRedirect('/admin/delivery-types');

    expect($type->refresh())->code->toBe('COD')
        ->and($type->name->get())->toBe('Накладений платіж');
});
