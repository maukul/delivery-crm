<?php

namespace Database\Factories\Geo;

use App\Models\Geo\District;
use App\Models\Geo\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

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
        $name = fake()->unique()->numerify('Район ####');

        return [
            'region_id' => Region::factory(),
            'name' => ['uk' => $name, 'en' => str_replace('Район', 'District', $name)],
        ];
    }
}
