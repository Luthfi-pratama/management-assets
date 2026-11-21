<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use Database\Factories\PmChecklistTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PmChecklistTemplate extends Model
{
    /** @use HasFactory<PmChecklistTemplateFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'subcategory_id',
        'name',
        'items',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(AssetSubcategory::class, 'subcategory_id');
    }
}
