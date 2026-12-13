<?php

namespace Database\Seeders\Dictionaries;

use App\Models\CargoType;
use Illuminate\Database\Seeder;

/**
 * Categories of cargo a manifest may name.
 *
 * A type with the same Ukrainian name, active or in the trash, is left as it is.
 */
class CargoTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->cargoTypes() as $name) {
            $exists = CargoType::withTrashed()->whereRaw("name->>'uk' = ?", [$name['uk']])->exists();

            if (! $exists) {
                CargoType::create(['name' => $name]);
            }
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function cargoTypes(): array
    {
        return [
            ['uk' => 'Документи', 'ru' => 'Документы', 'en' => 'Documents'],
            ['uk' => 'Посилки', 'ru' => 'Посылки', 'en' => 'Parcels'],
            ['uk' => 'Вантаж', 'ru' => 'Груз', 'en' => 'Cargo'],
            ['uk' => 'Палети', 'ru' => 'Паллеты', 'en' => 'Pallets'],
        ];
    }
}
