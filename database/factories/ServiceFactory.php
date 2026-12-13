<?php

namespace Database\Factories;

use App\Enums\ServiceScope;
use App\Models\Currency;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->regexify('[a-z]{4,10}-[a-z0-9]{2,6}'),
            'name' => [
                'uk' => 'Послуга '.fake('uk_UA')->word(),
                'ru' => 'Услуга '.fake('ru_RU')->word(),
                'en' => 'Service '.fake('en_US')->word(),
            ],
            'scope' => ServiceScope::Domestic,
            'currency_id' => Currency::factory(),
            'volumetric_factor' => 250,
            'show_in_widget' => false,
            'position' => fake()->numberBetween(1, 999) * Service::POSITION_STEP,
        ];
    }

    public function domestic(): static
    {
        return $this->state(['scope' => ServiceScope::Domestic]);
    }

    public function international(): static
    {
        return $this->state(['scope' => ServiceScope::International]);
    }

    public function inWidget(): static
    {
        return $this->state(['show_in_widget' => true]);
    }
}
