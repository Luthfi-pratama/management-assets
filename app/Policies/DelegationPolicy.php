<?php

namespace App\Policies;

use App\Models\Delegation;
use App\Models\User;

/**
 * SUPER_ADMIN manages every delegation; an approver (Pejabat/Manajemen) manages only
 * the delegations of their own authority (PRD §2.2).
 */
class DelegationPolicy
{
    public const APPROVER_ROLES = ['PEJABAT_PERSETUJUAN', 'MANAJEMEN'];

    public function viewAny(User $user): bool
    {
        return $this->managesAll($user) || $this->isApprover($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Delegation $delegation): bool
    {
        return $this->managesAll($user) || $delegation->delegator_id === $user->id;
    }

    public function managesAll(User $user): bool
    {
        return $user->can('user.manage');
    }

    private function isApprover(User $user): bool
    {
        return $user->hasAnyRole(self::APPROVER_ROLES);
    }
}
