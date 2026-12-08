<?php

namespace App\Models;

use App\Enums\AssetReceiptStatus;
use App\Models\Concerns\HasAuditLog;
use Database\Factories\AssetReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AssetReceipt extends Model
{
    /** @use HasFactory<AssetReceiptFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'bast_number',
        'received_on',
        'vendor_id',
        'funding_source_id',
        'contract_number',
        'notes',
        'status',
        'created_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => AssetReceiptStatus::DRAF->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_on' => 'date:Y-m-d',
            'status' => AssetReceiptStatus::class,
        ];
    }

    protected function auditLogName(): string
    {
        return 'receipt';
    }

    /**
     * Restrict receipts to those containing at least one asset in the user's units
     * unless the user holds `asset.view_all`.
     *
     * @param  Builder<AssetReceipt>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        $query->whereHas('items.asset', fn (Builder $q) => $q->whereIn('unit_id', $unitIds === [] ? [-1] : $unitIds));
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function fundingSource(): BelongsTo
    {
        return $this->belongsTo(FundingSource::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssetReceiptItem::class, 'receipt_id')->orderBy('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderByDesc('id');
    }
}
