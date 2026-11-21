<?php

namespace Database\Factories;

use App\Models\Delegation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delegation>
 */
class DelegationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'delegator_id' => User::factory(),
            'delegate_id' => User::factory(),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(7)->toDateString(),
            'reason' => 'Cuti tahunan',
            'is_active' => true,
            'created_by' => null,
        ];
    }
}
