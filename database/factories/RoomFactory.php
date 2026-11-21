<?php

namespace Database\Factories;

use App\Models\Floor;
use App\Models\Room;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'floor_id' => Floor::factory(),
            'unit_id' => Unit::factory(),
            'code' => strtoupper(fake()->unique()->bothify('R-###??')),
            'name' => 'Ruang '.fake()->unique()->word(),
            'is_active' => true,
        ];
    }
}
