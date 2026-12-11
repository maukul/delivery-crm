<?php

namespace Database\Factories\Geo;

use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Street>
 */
class StreetFactory extends Factory
{
    protected $model = Street::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->numerify('Вулиця ####');

        return [
            'settlement_id' => Settlement::factory(),
            'street_type_id' => StreetType::factory(),
            'name' => ['uk' => $name, 'en' => str_replace('Вулиця', 'Street', $name)],
            'postal_code' => null,
        ];
    }

    /**
     * Without a street type, such as «Майдан».
     */
    public function withoutType(): static
    {
        return $this->state(['street_type_id' => null]);
    }
}
