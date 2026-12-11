<?php

namespace App\Policies;

use App\Models\Disposal;
use App\Models\User;

class DisposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('disposal.view');
    }

    public function view(User $user, Disposal $disposal): bool
    {
        return $user->can('disposal.view');
    }

    public function propose(User $user): bool
    {
        return $user->can('disposal.propose');
    }

    public function recommend(User $user): bool
    {
        return $user->can('disposal.recommend');
    }
}
