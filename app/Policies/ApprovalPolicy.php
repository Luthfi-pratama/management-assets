<?php

namespace App\Policies;

use App\Models\User;

class ApprovalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('mutation.approve') || $user->can('disposal.approve');
    }
}
