<?php

namespace Tests\Fixtures\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;

/**
 * @extends Factory<District>
 */
class DistrictFactory extends Factory
{
    protected $model = District::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fixture_region_id' => Region::factory(),
            'name' => [
                'uk' => fake('uk_UA')->streetName(),
                'ru' => fake('ru_RU')->streetName(),
                'en' => fake('en_US')->streetName(),
            ],
        ];
    }
}
