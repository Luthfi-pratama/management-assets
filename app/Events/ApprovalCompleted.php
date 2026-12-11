<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ApprovalCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Model $approvable,
        public readonly User $lastApprover,
    ) {}
}
