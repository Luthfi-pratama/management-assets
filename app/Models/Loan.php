<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\LoanStatus;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'asset_id',
        'owner_unit_id',
        'borrower_unit_id',
        'borrower_room_id',
        'requested_by',
        'reason',
        'starts_on',
        'due_on',
        'status',
        'decided_by',
        'decided_at',
        'decision_reason',
        'handed_over_at',
        'returned_at',
        'return_condition',
        'return_notes',
        'last_overdue_reminded_on',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => LoanStatus::DIAJUKAN->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'due_on' => 'date:Y-m-d',
            'status' => LoanStatus::class,
            'decided_at' => 'datetime',
            'handed_over_at' => 'datetime',
            'returned_at' => 'datetime',
            'return_condition' => AssetCondition::class,
            'last_overdue_reminded_on' => 'date:Y-m-d',
        ];
    }

    protected function auditLogName(): string
    {
        return 'loan';
    }

    /**
     * @param  Builder<Loan>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        $query->where(function (Builder $q) use ($unitIds, $user): void {
            $q->where('requested_by', $user->id);
            if ($unitIds !== []) {
                $q->orWhereIn('owner_unit_id', $unitIds)
                    ->orWhereIn('borrower_unit_id', $unitIds);
            }
        });
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function ownerUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'owner_unit_id');
    }

    public function borrowerUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'borrower_unit_id');
    }

    public function borrowerRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'borrower_room_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
