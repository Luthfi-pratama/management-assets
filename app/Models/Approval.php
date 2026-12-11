<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStep;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Approval extends Model
{
    use HasAuditLog;

    protected $fillable = [
        'approvable_type',
        'approvable_id',
        'step',
        'sequence',
        'approver_id',
        'on_behalf_of_id',
        'decision',
        'reason',
        'decided_at',
        'last_reminded_on',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'decision' => ApprovalDecision::MENUNGGU->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => ApprovalStep::class,
            'sequence' => 'integer',
            'decision' => ApprovalDecision::class,
            'decided_at' => 'datetime',
            'last_reminded_on' => 'date:Y-m-d',
        ];
    }

    protected function auditLogName(): string
    {
        return 'approval';
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function onBehalfOf(): BelongsTo
    {
        return $this->belongsTo(User::class, 'on_behalf_of_id');
    }
}
