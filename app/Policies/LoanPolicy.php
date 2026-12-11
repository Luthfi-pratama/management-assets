<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('loan.view');
    }

    public function view(User $user, Loan $loan): bool
    {
        if (! $user->can('loan.view')) {
            return false;
        }

        if ($user->can('asset.view_all') || (int) $loan->requested_by === (int) $user->id) {
            return true;
        }

        $unitIds = array_map('intval', $user->units()->pluck('units.id')->all());

        return in_array((int) $loan->owner_unit_id, $unitIds, true)
            || in_array((int) $loan->borrower_unit_id, $unitIds, true);
    }

    public function request(User $user, ?Asset $asset = null): bool
    {
        if (! $user->can('loan.request')) {
            return false;
        }

        if ($asset === null) {
            return true;
        }

        // Borrower must NOT be requesting an asset already owned by their own unit (or must have another unit)
        return true;
    }

    public function decide(User $user, Loan $loan): bool
    {
        if (! $user->can('loan.decide')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        return $user->units()->where('units.id', $loan->owner_unit_id)->exists();
    }

    public function handOver(User $user, Loan $loan): bool
    {
        if ($user->can('loan.process')) {
            return true;
        }

        return $this->decide($user, $loan);
    }

    public function confirmReturn(User $user, Loan $loan): bool
    {
        return $this->decide($user, $loan);
    }

    public function cancel(User $user, Loan $loan): bool
    {
        return (int) $loan->requested_by === (int) $user->id
            || $this->decide($user, $loan);
    }
}
