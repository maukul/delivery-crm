<?php

use App\Models\DeliveryType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('stores a delivery type with its code and name', function () {
    app()->setLocale('uk');

    $type = DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж']]);

    expect($type->fresh()->optionLabel())->toBe('COD — Накладений платіж');
});

it('accepts codes of a capital letter followed by capitals or digits', function (string $code) {
    DB::table('delivery_types')->insert(['code' => $code, 'name' => '{"uk": "Тип"}', 'created_at' => now(), 'updated_at' => now()]);

    expect(DeliveryType::query()->where('code', $code)->exists())->toBeTrue();
})->with(['COD', 'D2', 'A123456789']);

it('rejects malformed codes in the database', function (string $code) {
    expect(fn () => DB::table('delivery_types')->insert(['code' => $code, 'name' => '{"uk": "Тип"}', 'created_at' => now(), 'updated_at' => now()]))
        ->toThrow(QueryException::class);
})->with([
    'one letter' => ['C'],
    'starting with a digit' => ['1PL'],
    'hyphen' => ['CO-D'],
    'lower case' => ['cod'],
    'cyrillic' => ['КОД'],
    'eleven characters' => ['A1234567890'],
]);

it('does not change the code after creation', function () {
    $type = DeliveryType::factory()->create(['code' => 'COD']);

    expect(fn () => $type->update(['code' => 'PPD']))->toThrow(LogicException::class)
        ->and($type->fresh()->code)->toBe('COD');
});

it('keeps codes unique among active types', function () {
    DeliveryType::factory()->create(['code' => 'COD'])->delete();
    DeliveryType::factory()->create(['code' => 'COD']);

    expect(fn () => DeliveryType::factory()->create(['code' => 'COD']))->toThrow(QueryException::class);
});

it('offers active types in code order', function () {
    DeliveryType::factory()->create(['code' => 'PPD']);
    DeliveryType::factory()->create(['code' => 'COD']);
    DeliveryType::factory()->create(['code' => 'D2']);
    DeliveryType::factory()->create(['code' => 'AAA'])->delete();

    expect(DeliveryType::selectableQuery()->ordered()->pluck('code')->all())->toBe(['COD', 'D2', 'PPD']);
});

it('names the table in trash messages', function () {
    app()->setLocale('uk');

    expect(__('models.delivery_types'))->toBe('Типи доставки');
});
