<?php

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    protected $model = Currency::class;

    /**
     * Codes start with X, so they never clash with real codes that tests
     * and seed data name, such as USD or EUR.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->regexify('X[A-Z]{2}');

        return [
            'code' => $code,
            'name' => ['uk' => "Валюта {$code}", 'ru' => "Валюта {$code}", 'en' => "Currency {$code}"],
            'rate' => fake()->randomFloat(6, 0.01, 100),
            'is_active' => true,
        ];
    }

    /**
     * The hryvnia, the base currency.
     */
    public function base(): static
    {
        return $this->state([
            'code' => Currency::BASE,
            'name' => ['uk' => 'Гривня', 'ru' => 'Гривна', 'en' => 'Hryvnia'],
            'rate' => 1,
            'is_active' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
