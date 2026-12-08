<?php

namespace App\Models;

use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceSchedule extends Model
{
    use HasAuditLog;

    protected $fillable = [
        'asset_id',
        'type',
        'interval_months',
        'next_due_on',
        'planned_executor',
        'vendor_id',
        'checklist_template_id',
        'is_active',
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
        ];
    }

    protected function auditLogName(): string
    {
        return 'maintenance';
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
}
