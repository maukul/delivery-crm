<?php

namespace Database\Factories\Geo;

use App\Models\Geo\Country;
use App\Models\Geo\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Region>
 */
class RegionFactory extends Factory
{
    protected $model = Region::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->numerify('Область ####');

        return [
            'country_id' => Country::factory(),
            'name' => ['uk' => $name, 'en' => str_replace('Область', 'Region', $name)],
        ];
    }
}
