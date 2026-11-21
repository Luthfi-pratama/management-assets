<?php

namespace App\Models;

use App\Enums\TechnicianField;
use App\Models\Concerns\HasAuditLog;
use Database\Factories\AssetSubcategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetSubcategory extends Model
{
    /** @use HasFactory<AssetSubcategoryFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'category_id',
        'code',
        'name',
        'default_useful_life_months',
        'pm_interval_months',
        'requires_calibration',
        'calibration_interval_months',
        'technician_field',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_useful_life_months' => 'integer',
            'pm_interval_months' => 'integer',
            'requires_calibration' => 'boolean',
            'calibration_interval_months' => 'integer',
            'technician_field' => TechnicianField::class,
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function checklistTemplates(): HasMany
    {
        return $this->hasMany(PmChecklistTemplate::class, 'subcategory_id');
    }
}
