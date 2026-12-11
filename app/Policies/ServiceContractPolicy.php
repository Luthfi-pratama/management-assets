<?php

namespace App\Policies;

use App\Models\ServiceContract;
use App\Models\User;

class ServiceContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('contract.view');
    }

    public function view(User $user, ServiceContract $contract): bool
    {
        return $user->can('contract.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('contract.manage');
    }
}
