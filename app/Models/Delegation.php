<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use Carbon\CarbonInterface;
use Database\Factories\DelegationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An approver (delegator) hands their approval authority to another user
 * (delegate) for a date range — "Plt/Plh" (PRD §2.2).
 */
class Delegation extends Model
{
    /** @use HasFactory<DelegationFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'delegator_id',
        'delegate_id',
        'starts_on',
        'ends_on',
        'reason',
        'is_active',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected function auditLogName(): string
    {
        return 'user';
    }

    public function delegator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegator_id');
    }

    public function delegate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegate_id');
    }

    /**
     * Delegations that are switched on and cover the given date.
     *
     * @param  Builder<Delegation>  $query
     */
    #[Scope]
    protected function effectiveOn(Builder $query, CarbonInterface $date): void
    {
        $query->where('is_active', true)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date);
    }
}
