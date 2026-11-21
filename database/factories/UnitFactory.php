<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('U???')),
            'name' => 'Unit '.fake()->unique()->words(2, true),
            'head_user_id' => null,
            'is_active' => true,
        ];
    }
}
