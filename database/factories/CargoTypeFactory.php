<?php

namespace Database\Factories;

use App\Models\CargoType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CargoType>
 */
class CargoTypeFactory extends Factory
{
    protected $model = CargoType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => [
                'uk' => 'Вантаж '.fake('uk_UA')->unique()->word(),
                'ru' => 'Груз '.fake('ru_RU')->word(),
                'en' => 'Cargo '.fake('en_US')->word(),
            ],
        ];
    }
}
