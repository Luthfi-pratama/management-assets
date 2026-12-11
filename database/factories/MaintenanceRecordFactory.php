<?php

namespace Database\Factories;

use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Models\Asset;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRecord>
 */
class MaintenanceRecordFactory extends Factory
{
    protected $model = MaintenanceRecord::class;

    public function definition(): array
    {
        $performed = now('Asia/Jakarta')->subDays(2);

        return [
            'asset_id' => Asset::factory(),
            'type' => MaintenanceType::PM,
            'performed_on' => $performed->toDateString(),
            'executor_type' => PlannedExecutor::INTERNAL,
            'executor_name' => 'Teknisi Internal',
            'result' => MaintenanceResult::LULUS,
            'cost' => 0,
            'next_due_on' => $performed->copy()->addMonths(6)->toDateString(),
            'performed_by' => User::factory(),
        ];
    }
}
