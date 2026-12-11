<?php

namespace Database\Factories\Geo;

use App\Models\Geo\StreetType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StreetType>
 */
class StreetTypeFactory extends Factory
{
    protected $model = StreetType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numerify('####');

        return [
            'name' => ['uk' => "тип {$number}", 'en' => "type {$number}"],
            'short_name' => ['uk' => "т{$number}.", 'en' => "t{$number}."],
        ];
    }
}
