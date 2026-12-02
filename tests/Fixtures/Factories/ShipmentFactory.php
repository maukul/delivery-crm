<?php

namespace Tests\Fixtures\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;
use Tests\Fixtures\Models\Shipment;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fixture_country_id' => Country::factory(),
            'fixture_region_id' => null,
        ];
    }

    /**
     * Ship to a region of the shipment's country.
     */
    public function forRegion(Region $region): static
    {
        return $this->state([
            'fixture_country_id' => $region->fixture_country_id,
            'fixture_region_id' => $region->id,
        ]);
    }
}
