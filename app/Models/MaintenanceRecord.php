<?php

namespace App\Models;

use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Models\Concerns\HasAuditLog;
use Database\Factories\MaintenanceRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MaintenanceRecord extends Model
{
    /** @use HasFactory<MaintenanceRecordFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'schedule_id',
        'asset_id',
        'type',
        'performed_on',
        'executor_type',
        'executor_name',
        'vendor_id',
        'result',
        'certificate_number',
        'certificate_valid_until',
        'checklist_answers',
        'cost',
        'notes',
        'next_due_on',
        'next_due_override_reason',
        'performed_by',
        'generated_ticket_id',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'cost' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MaintenanceType::class,
            'performed_on' => 'date:Y-m-d',
            'executor_type' => PlannedExecutor::class,
            'result' => MaintenanceResult::class,
            'certificate_valid_until' => 'date:Y-m-d',
            'checklist_answers' => 'array',
            'cost' => 'decimal:2',
            'next_due_on' => 'date:Y-m-d',
        ];
    }

    protected function auditLogName(): string
    {
        return 'maintenance';
    }

    /**
     * @param  Builder<MaintenanceRecord>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        $query->whereHas('asset', fn (Builder $aq) => $aq->whereIn('unit_id', $unitIds === [] ? [-1] : $unitIds));
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'schedule_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function generatedTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'generated_ticket_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
