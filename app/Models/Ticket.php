<?php

namespace App\Models;

use App\Enums\TechnicianField;
use App\Enums\TicketFunctionTestResult;
use App\Enums\TicketStatus;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Models\Concerns\HasAuditLog;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'asset_id',
        'reporter_id',
        'urgency',
        'symptom',
        'usability',
        'status',
        'technician_field',
        'assigned_to',
        'response_due_at',
        'resolution_due_at',
        'responded_at',
        'started_at',
        'completed_at',
        'closed_at',
        'cancelled_reason',
        'diagnosis',
        'action_taken',
        'spare_parts',
        'cost',
        'vendor_id',
        'sent_to_vendor_at',
        'returned_from_vendor_at',
        'function_test_result',
        'reopened_count',
        'is_sla_breached',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TicketStatus::BARU->value,
        'cost' => 0,
        'reopened_count' => 0,
        'is_sla_breached' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urgency' => Urgency::class,
            'usability' => TicketUsability::class,
            'status' => TicketStatus::class,
            'technician_field' => TechnicianField::class,
            'function_test_result' => TicketFunctionTestResult::class,
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'responded_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'closed_at' => 'datetime',
            'sent_to_vendor_at' => 'datetime',
            'returned_from_vendor_at' => 'datetime',
            'cost' => 'decimal:2',
            'reopened_count' => 'integer',
            'is_sla_breached' => 'boolean',
        ];
    }

    protected function auditLogName(): string
    {
        return 'ticket';
    }

    /**
     * Restrict tickets to the user's units unless they hold `asset.view_all`.
     *
     * @param  Builder<Ticket>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        $query->where(function (Builder $q) use ($unitIds, $user): void {
            $q->where('reporter_id', $user->id);

            if ($unitIds !== []) {
                $q->orWhereHas('asset', fn (Builder $aq) => $aq->whereIn('unit_id', $unitIds));
            }
        });
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, [TicketStatus::DITUTUP, TicketStatus::DIBATALKAN], true);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderBy('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
