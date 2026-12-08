<?php

namespace App\Services;

use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Models\Asset;
use App\Models\MaintenanceSchedule;
use App\Models\PmChecklistTemplate;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Generates initial preventive maintenance and calibration schedules when an asset
 * becomes SIAP_PAKAI (PRD FR-03.3, ARCHITECTURE §5.2).
 */
class MaintenanceScheduler
{
    /**
     * @return Collection<int, MaintenanceSchedule>
     */
    public function createInitialSchedules(Asset $asset, ?CarbonInterface $baseDate = null): Collection
    {
        $asset->loadMissing('subcategory');
        $subcategory = $asset->subcategory;

        if ($subcategory === null) {
            return collect();
        }

        $base = ($baseDate ?? now('Asia/Jakarta'))->copy()->startOfDay();
        $schedules = collect();

        if ($subcategory->pm_interval_months !== null && $subcategory->pm_interval_months > 0) {
            $templateId = PmChecklistTemplate::query()
                ->where('subcategory_id', $subcategory->id)
                ->where('is_active', true)
                ->value('id');

            $pmSchedule = MaintenanceSchedule::query()->firstOrCreate(
                [
                    'asset_id' => $asset->id,
                    'type' => MaintenanceType::PM,
                ],
                [
                    'interval_months' => $subcategory->pm_interval_months,
                    'next_due_on' => $base->copy()->addMonthsNoOverflow($subcategory->pm_interval_months)->toDateString(),
                    'planned_executor' => PlannedExecutor::INTERNAL,
                    'vendor_id' => $asset->vendor_id,
                    'checklist_template_id' => $templateId,
                    'is_active' => true,
                ],
            );

            $schedules->push($pmSchedule);
        }

        if ($asset->requires_calibration) {
            $calInterval = $subcategory->calibration_interval_months ?: 12;

            $calSchedule = MaintenanceSchedule::query()->firstOrCreate(
                [
                    'asset_id' => $asset->id,
                    'type' => MaintenanceType::KALIBRASI,
                ],
                [
                    'interval_months' => $calInterval,
                    'next_due_on' => $base->copy()->addMonthsNoOverflow($calInterval)->toDateString(),
                    'planned_executor' => PlannedExecutor::INSTITUSI_PENGUJI,
                    'vendor_id' => $asset->vendor_id,
                    'checklist_template_id' => null,
                    'is_active' => true,
                ],
            );

            $schedules->push($calSchedule);
        }

        return $schedules;
    }
}
