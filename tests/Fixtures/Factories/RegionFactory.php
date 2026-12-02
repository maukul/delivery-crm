<?php

namespace Tests\Fixtures\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;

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
        return [
            'fixture_country_id' => Country::factory(),
            'code' => fake()->unique()->bothify('??-###'),
            'name' => [
                'uk' => fake('uk_UA')->city(),
                'ru' => fake('ru_RU')->city(),
                'en' => fake('en_US')->city(),
            ],
        ];
    }

    /**
     * Keep only the required uk and en translations.
     */
    public function onlyRequiredLocales(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => ['uk' => $attributes['name']['uk'], 'en' => $attributes['name']['en']],
        ]);
    }
}
