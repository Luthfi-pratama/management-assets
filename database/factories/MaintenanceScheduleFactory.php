<?php

namespace Database\Factories;

use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Models\Asset;
use App\Models\MaintenanceSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceSchedule>
 */
class MaintenanceScheduleFactory extends Factory
{
    protected $model = MaintenanceSchedule::class;

    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'type' => MaintenanceType::PM,
            'interval_months' => 6,
            'next_due_on' => now('Asia/Jakarta')->addDays(15)->toDateString(),
            'planned_executor' => PlannedExecutor::INTERNAL,
            'is_active' => true,
        ];
    }
}
