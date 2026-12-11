<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\StockOpnameFollowUp;
use App\Enums\StockOpnameItemResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    protected $fillable = [
        'stock_opname_id',
        'asset_id',
        'expected_room_id',
        'found_room_id',
        'result',
        'condition_found',
        'label_ok',
        'checked_by',
        'checked_at',
        'follow_up',
        'follow_up_ref',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'result' => StockOpnameItemResult::BELUM_DICEK->value,
        'label_ok' => true,
        'follow_up' => StockOpnameFollowUp::TIDAK_ADA->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => StockOpnameItemResult::class,
            'condition_found' => AssetCondition::class,
            'label_ok' => 'boolean',
            'checked_at' => 'datetime',
            'follow_up' => StockOpnameFollowUp::class,
        ];
    }

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function expectedRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'expected_room_id');
    }

    public function foundRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'found_room_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
