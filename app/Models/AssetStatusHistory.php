<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AssetStatusHistory extends Model
{
    protected $fillable = [
        'asset_id',
        'from_status',
        'to_status',
        'from_condition',
        'to_condition',
        'reason',
        'changed_by',
        'source_type',
        'source_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => AssetStatus::class,
            'to_status' => AssetStatus::class,
            'from_condition' => AssetCondition::class,
            'to_condition' => AssetCondition::class,
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
