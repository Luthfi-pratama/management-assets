<?php

namespace Database\Factories;

use App\Enums\ReasonContext;
use App\Models\ReasonTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReasonTemplate>
 */
class ReasonTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'context' => fake()->randomElement(ReasonContext::cases()),
            'text' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
