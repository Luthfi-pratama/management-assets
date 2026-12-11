<?php

namespace App\Policies;

use App\Enums\AssetReceiptStatus;
use App\Enums\TechnicianField;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\User;

class AssetReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('receipt.view');
    }

    public function view(User $user, AssetReceipt $receipt): bool
    {
        if (! $user->can('receipt.view')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        return $receipt->items()
            ->whereHas('asset', fn ($q) => $q->whereIn('unit_id', $unitIds === [] ? [-1] : $unitIds))
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('receipt.manage');
    }

    public function update(User $user, AssetReceipt $receipt): bool
    {
        return $user->can('receipt.manage') && $receipt->status === AssetReceiptStatus::DRAF;
    }

    public function submit(User $user, AssetReceipt $receipt): bool
    {
        return $user->can('receipt.manage') && $receipt->status === AssetReceiptStatus::DRAF;
    }

    public function uploadBast(User $user, AssetReceipt $receipt): bool
    {
        return $user->can('receipt.manage') && $receipt->status !== AssetReceiptStatus::SELESAI;
    }

    public function functionTest(User $user, AssetReceipt $receipt, AssetReceiptItem $item): bool
    {
        if (! $user->can('receipt.function_test')) {
            return false;
        }

        if ($item->receipt_id !== $receipt->id
            || ! $item->requires_function_test
            || $item->isResolved()
            || ! $this->isAwaitingProcessing($receipt)) {
            return false;
        }

        $item->loadMissing('asset.subcategory');
        $requiredField = $item->asset?->subcategory?->technician_field ?? TechnicianField::ELEKTROMEDIS;

        return $user->technician_field === $requiredField;
    }

    public function returnItem(User $user, AssetReceipt $receipt, AssetReceiptItem $item): bool
    {
        return $user->can('receipt.manage')
            && $item->receipt_id === $receipt->id
            && $this->isAwaitingProcessing($receipt)
            && $item->canBeReturned();
    }

    public function confirmItem(User $user, AssetReceipt $receipt, AssetReceiptItem $item): bool
    {
        if (! $user->can('receipt.confirm')) {
            return false;
        }

        if ($item->receipt_id !== $receipt->id) {
            return false;
        }

        if (! $this->isAwaitingProcessing($receipt)) {
            return false;
        }

        $item->loadMissing('asset');

        return $item->asset !== null
            && $user->units()->where('units.id', $item->asset->unit_id)->exists();
    }

    private function isAwaitingProcessing(AssetReceipt $receipt): bool
    {
        return in_array($receipt->status, [
            AssetReceiptStatus::MENUNGGU_UJI_FUNGSI,
            AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT,
        ], true);
    }
}
