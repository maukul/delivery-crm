<?php

namespace Database\Factories\Geo;

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A settlement of a country outside regions by default.
 *
 * @extends Factory<Settlement>
 */
class SettlementFactory extends Factory
{
    protected $model = Settlement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->numerify('Пункт #####');

        return [
            'country_id' => Country::factory(),
            'region_id' => null,
            'district_id' => null,
            'name' => ['uk' => $name, 'en' => str_replace('Пункт', 'Place', $name)],
            'kind' => null,
            'kind_short' => null,
        ];
    }

    /**
     * In a region, and in its country.
     */
    public function inRegion(?Region $region = null): static
    {
        return $this->state(function () use ($region): array {
            $region ??= Region::factory()->create();

            return ['country_id' => $region->country_id, 'region_id' => $region->id, 'district_id' => null];
        });
    }

    /**
     * In a district, and in its region and country.
     */
    public function inDistrict(?District $district = null): static
    {
        return $this->state(function () use ($district): array {
            $district ??= District::factory()->create();
            $region = Region::query()->withTrashed()->findOrFail($district->region_id);

            return ['country_id' => $region->country_id, 'region_id' => $region->id, 'district_id' => $district->id];
        });
    }

    /**
     * A city: «місто», shortened to «м.».
     */
    public function city(): static
    {
        return $this->state([
            'kind' => ['uk' => 'місто', 'ru' => 'город', 'en' => 'city'],
            'kind_short' => ['uk' => 'м.', 'ru' => 'г.', 'en' => 'c.'],
        ]);
    }

    /**
     * With alternative names, in order.
     */
    public function withAliases(int $count = 2): static
    {
        return $this->afterCreating(function (Settlement $settlement) use ($count): void {
            foreach (range(1, $count) as $position) {
                $settlement->aliases()->create(['name' => fake()->unique()->numerify('Інша назва ####'), 'position' => $position]);
            }
        });
    }

    /**
     * With postal codes, the first of them primary.
     *
     * @param  list<string>  $codes
     */
    public function withPostalCodes(array $codes = ['07400', '07401']): static
    {
        return $this->afterCreating(function (Settlement $settlement) use ($codes): void {
            foreach (array_values($codes) as $index => $code) {
                $settlement->postalCodes()->create(['code' => $code, 'is_primary' => $index === 0, 'position' => $index + 1]);
            }
        });
    }
}
