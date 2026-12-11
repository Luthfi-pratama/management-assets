<?php

namespace App\Models;

use App\Enums\StockOpnameStatus;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'name',
        'period_start',
        'period_end',
        'scope',
        'status',
        'created_by',
        'closed_by',
        'closed_at',
        'signed_by',
        'signed_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => StockOpnameStatus::DRAF->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'scope' => 'array',
            'status' => StockOpnameStatus::class,
            'closed_at' => 'datetime',
            'signed_at' => 'datetime',
        ];
    }

    protected function auditLogName(): string
    {
        return 'stock_opname';
    }

    /**
     * @param  Builder<StockOpname>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = array_map('intval', $user->units()->pluck('units.id')->all());

        $query->where(function (Builder $q) use ($unitIds): void {
            if ($unitIds !== []) {
                $q->whereHas('items.asset', fn (Builder $aq) => $aq->whereIn('unit_id', $unitIds));
            } else {
                $q->whereRaw('1 = 0');
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class, 'stock_opname_id');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(StockOpnameFinding::class, 'stock_opname_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }
}
