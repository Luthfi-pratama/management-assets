<?php

namespace App\Models;

use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ServiceContract extends Model
{
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'vendor_id',
        'starts_on',
        'ends_on',
        'scope',
        'value',
        'notes',
        'is_active',
        'last_warned_on',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'value' => 0,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
            'value' => 'decimal:2',
            'is_active' => 'boolean',
            'last_warned_on' => 'date:Y-m-d',
        ];
    }

    protected function auditLogName(): string
    {
        return 'contract';
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'asset_service_contract')->withTimestamps();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
