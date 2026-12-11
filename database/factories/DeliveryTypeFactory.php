<?php

namespace Database\Factories;

use App\Models\DeliveryType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryType>
 */
class DeliveryTypeFactory extends Factory
{
    protected $model = DeliveryType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = fake()->unique()->regexify('[A-Z][A-Z0-9]{2,5}');

        return [
            'code' => $code,
            'name' => ['uk' => "Тип {$code}", 'ru' => "Тип {$code}", 'en' => "Type {$code}"],
        ];
    }
}
