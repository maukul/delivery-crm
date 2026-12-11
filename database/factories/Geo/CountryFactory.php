<?php

namespace Database\Factories\Geo;

use App\Models\Geo\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    protected $model = Country::class;

    /**
     * Codes from the user-assigned ISO ranges, so generated countries never
     * take a real code such as UA that a test names.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->randomElement([
                ...array_map(fn (string $letter): string => "X{$letter}", range('A', 'Z')),
                ...array_map(fn (string $letter): string => "Q{$letter}", range('M', 'Z')),
            ]),
            'name' => [
                'uk' => fake('uk_UA')->unique()->country(),
                'en' => fake('en_US')->country(),
            ],
        ];
    }
}
