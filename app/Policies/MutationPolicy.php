<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\Mutation;
use App\Models\User;

class MutationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('mutation.view');
    }

    public function view(User $user, Mutation $mutation): bool
    {
        if (! $user->can('mutation.view')) {
            return false;
        }

        if ($user->can('asset.view_all') || (int) $mutation->requested_by === (int) $user->id) {
            return true;
        }

        $unitIds = array_map('intval', $user->units()->pluck('units.id')->all());

        return in_array((int) $mutation->from_unit_id, $unitIds, true)
            || in_array((int) $mutation->to_unit_id, $unitIds, true);
    }

    public function request(User $user, ?Asset $asset = null): bool
    {
        if ($user->can('mutation.process')) {
            return true;
        }

        if (! $user->can('mutation.request')) {
            return false;
        }

        if ($asset === null) {
            return true;
        }

        return $user->units()->where('units.id', $asset->unit_id)->exists();
    }

    public function process(User $user, Mutation $mutation): bool
    {
        return $user->can('mutation.process');
    }

    public function receive(User $user, Mutation $mutation): bool
    {
        if (! $user->can('mutation.receive')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        return $user->units()->where('units.id', $mutation->to_unit_id)->exists();
    }

    public function cancel(User $user, Mutation $mutation): bool
    {
        return (int) $mutation->requested_by === (int) $user->id
            || $user->can('mutation.process');
    }
}
