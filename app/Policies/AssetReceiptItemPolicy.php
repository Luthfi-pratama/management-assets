<?php

namespace App\Policies;

use App\Models\AssetReceiptItem;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AssetReceiptItemPolicy
{
    public function view(User $user, AssetReceiptItem $item): bool
    {
        $item->loadMissing('receipt');

        return $item->receipt !== null
            && Gate::forUser($user)->allows('view', $item->receipt);
    }
}
