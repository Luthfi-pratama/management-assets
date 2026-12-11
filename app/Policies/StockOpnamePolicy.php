<?php

namespace App\Policies;

use App\Models\StockOpname;
use App\Models\User;

class StockOpnamePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('opname.view');
    }

    public function view(User $user, StockOpname $opname): bool
    {
        if (! $user->can('opname.view')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        $unitIds = array_map('intval', $user->units()->pluck('units.id')->all());
        $scopeUnits = array_map('intval', $opname->scope['unit_ids'] ?? []);

        if ($scopeUnits !== [] && array_intersect($unitIds, $scopeUnits) !== []) {
            return true;
        }

        return $unitIds !== [] && $opname->items()
            ->whereHas('asset', fn ($q) => $q->whereIn('unit_id', $unitIds))
            ->exists();
    }

    public function manage(User $user): bool
    {
        return $user->can('opname.manage');
    }

    public function check(User $user, StockOpname $opname): bool
    {
        if (! $user->can('opname.check')) {
            return false;
        }

        return $this->view($user, $opname);
    }

    public function sign(User $user, StockOpname $opname): bool
    {
        return $user->can('opname.sign');
    }
}
