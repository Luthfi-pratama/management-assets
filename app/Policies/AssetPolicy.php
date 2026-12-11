<?php

namespace App\Policies;

use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('asset.view');
    }

    public function view(User $user, Asset $asset): bool
    {
        if (! $user->can('asset.view')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        if ($user->units()->where('units.id', $asset->unit_id)->exists()) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        return $unitIds !== [] && $asset->loans()
            ->where('status', LoanStatus::DIPINJAM->value)
            ->whereIn('borrower_unit_id', $unitIds)
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('asset.create');
    }

    public function update(User $user, Asset $asset): bool
    {
        if (! $user->can('asset.update')) {
            return false;
        }

        return ! $asset->isCancelled() && $asset->status !== AssetStatus::DIHAPUSKAN;
    }

    public function updateTechnical(User $user, Asset $asset): bool
    {
        if (! $user->can('asset.update_technical')) {
            return false;
        }

        return ! $asset->isCancelled() && $asset->status !== AssetStatus::DIHAPUSKAN;
    }

    public function validate(User $user, Asset $asset): bool
    {
        return $this->update($user, $asset)
            && $asset->status === AssetStatus::TERDAFTAR_DRAFT
            && ! $asset->requiresFunctionTest();
    }

    public function cancel(User $user, Asset $asset): bool
    {
        if (! $user->can('asset.cancel')) {
            return false;
        }

        return ! $asset->isCancelled() && $asset->status === AssetStatus::TERDAFTAR_DRAFT;
    }

    public function import(User $user): bool
    {
        return $user->can('asset.import');
    }

    public function printLabel(User $user): bool
    {
        return $user->can('asset.label_print');
    }

    public function uploadAttachment(User $user, Asset $asset): bool
    {
        return $this->update($user, $asset) || $this->updateTechnical($user, $asset);
    }
}
