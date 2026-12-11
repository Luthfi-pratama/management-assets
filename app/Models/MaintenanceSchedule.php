<?php

namespace App\Models;

use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Models\Concerns\HasAuditLog;
use Database\Factories\MaintenanceScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceSchedule extends Model
{
    /** @use HasFactory<MaintenanceScheduleFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'asset_id',
        'type',
        'interval_months',
        'next_due_on',
        'planned_executor',
        'vendor_id',
        'checklist_template_id',
        'is_active',
        'last_notified_on',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'planned_executor' => PlannedExecutor::INTERNAL->value,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MaintenanceType::class,
            'interval_months' => 'integer',
            'next_due_on' => 'date:Y-m-d',
            'planned_executor' => PlannedExecutor::class,
            'is_active' => 'boolean',
            'last_notified_on' => 'date:Y-m-d',
        ];
    }

    protected function auditLogName(): string
    {
        return 'maintenance';
    }

    /**
     * @param  Builder<MaintenanceSchedule>  $query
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

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function checklistTemplate(): BelongsTo
    {
        return $this->belongsTo(PmChecklistTemplate::class, 'checklist_template_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class, 'schedule_id')->orderByDesc('performed_on');
    }
}
