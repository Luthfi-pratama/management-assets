<?php

namespace App\Policies;

use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\User;

class MaintenancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('maintenance.view');
    }

    public function viewSchedule(User $user, MaintenanceSchedule $schedule): bool
    {
        if (! $user->can('maintenance.view')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        return in_array((int) $schedule->asset?->unit_id, array_map('intval', $unitIds), true);
    }

    public function viewRecord(User $user, MaintenanceRecord $record): bool
    {
        if (! $user->can('maintenance.view')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        return in_array((int) $record->asset?->unit_id, array_map('intval', $unitIds), true);
    }

    public function schedule(User $user): bool
    {
        return $user->can('maintenance.schedule');
    }

    public function record(User $user): bool
    {
        return $user->can('maintenance.record');
    }

    public function manageTemplates(User $user): bool
    {
        return $user->can('maintenance.record') || $user->can('master.manage');
    }
}
