<?php

use App\Models\CargoType;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('stores a cargo type with its name in several languages', function () {
    $type = CargoType::factory()->create(['name' => ['uk' => 'Палети', 'en' => 'Pallets']]);

    app()->setLocale('en');
    expect($type->fresh()->optionLabel())->toBe('Pallets');

    app()->setLocale('ru');
    expect($type->fresh()->optionLabel())->toBe('Палети');
});

it('requires the ukrainian name in the database', function () {
    expect(fn () => DB::table('cargo_types')->insert(['name' => '{"en": "Pallets"}', 'created_at' => now(), 'updated_at' => now()]))
        ->toThrow(QueryException::class);
});

it('offers active types by name in the interface language', function () {
    app()->setLocale('uk');
    CargoType::factory()->create(['name' => ['uk' => 'Посилки']]);
    CargoType::factory()->create(['name' => ['uk' => 'Документи']]);
    CargoType::factory()->create(['name' => ['uk' => 'Вантаж']]);
    CargoType::factory()->create(['name' => ['uk' => 'Архів']])->delete();

    expect(CargoType::selectableQuery()->ordered()->get()->map->optionLabel()->all())->toBe(['Вантаж', 'Документи', 'Посилки']);
});

it('names the table in trash messages', function () {
    app()->setLocale('uk');

    expect(__('models.cargo_types'))->toBe('Типи вантажу');
});
