<?php

namespace Database\Factories;

use App\Models\BmdCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BmdCode>
 */
class BmdCodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('1.3.2.##.##.##.###'),
            'name' => fake()->unique()->words(3, true),
            'default_useful_life_months' => 60,
            'is_active' => true,
        ];
    }
}
