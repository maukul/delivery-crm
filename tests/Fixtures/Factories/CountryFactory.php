<?php

namespace Tests\Fixtures\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tests\Fixtures\Models\Country;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    protected $model = Country::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->countryCode(),
            'name' => [
                'uk' => fake('uk_UA')->country(),
                'ru' => fake('ru_RU')->country(),
                'en' => fake('en_US')->country(),
            ],
            'secret_note' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Keep only the required uk translation.
     */
    public function onlyRequiredLocales(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => ['uk' => $attributes['name']['uk']],
        ]);
    }

    /**
     * Give the country an area in square kilometres.
     */
    public function withArea(?float $area = null): static
    {
        return $this->state(fn (): array => [
            'area' => $area ?? fake()->randomFloat(3, 1, 9_999_999),
        ]);
    }
}
