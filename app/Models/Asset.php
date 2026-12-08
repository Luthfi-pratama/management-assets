<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Concerns\HasAuditLog;
use App\Support\Settings;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'inventory_code',
        'name',
        'subcategory_id',
        'bmd_code_id',
        'brand_id',
        'model',
        'serial_number',
        'room_id',
        'unit_id',
        'acquisition_date',
        'acquisition_value',
        'residual_value',
        'useful_life_months',
        'funding_source_id',
        'contract_number',
        'vendor_id',
        'warranty_starts_on',
        'warranty_ends_on',
        'permit_number',
        'risk_class',
        'requires_calibration',
        'manufacture_year',
        'parent_asset_id',
        'condition',
        'is_extracomptable',
        'photo_path',
        'cancelled_at',
        'cancelled_reason',
        'created_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'condition' => AssetCondition::BAIK->value,
        'residual_value' => 0,
        'requires_calibration' => false,
        'is_extracomptable' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date:Y-m-d',
            'warranty_starts_on' => 'date:Y-m-d',
            'warranty_ends_on' => 'date:Y-m-d',
            'acquisition_value' => 'decimal:2',
            'residual_value' => 'decimal:2',
            'useful_life_months' => 'integer',
            'manufacture_year' => 'integer',
            'requires_calibration' => 'boolean',
            'is_extracomptable' => 'boolean',
            'status' => AssetStatus::class,
            'condition' => AssetCondition::class,
            'cancelled_at' => 'datetime',
        ];
    }

    protected function auditLogName(): string
    {
        return 'asset';
    }

    /**
     * Operational status changes are audited explicitly by AssetStatusService with reason & context.
     *
     * @return list<string>
     */
    protected function auditExcept(): array
    {
        return ['status'];
    }

    /**
     * Restrict assets to the user's units unless the user holds `asset.view_all`.
     *
     * @param  Builder<Asset>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        $query->whereIn('unit_id', $unitIds === [] ? [-1] : $unitIds);
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * Medical assets (category MEDIS or calibration-required) must pass technician function
     * testing before becoming SIAP_PAKAI (PRD FR-03.2).
     */
    public function requiresFunctionTest(): bool
    {
        $this->loadMissing('subcategory.category');

        return $this->subcategory?->category?->code === 'MEDIS'
            || (bool) $this->requires_calibration;
    }

    /**
     * Active compliance flags displayed alongside operational status (PRD §3.1).
     *
     * @return list<string>
     */
    public function complianceFlags(): array
    {
        $flags = [];

        if ($this->warranty_ends_on !== null && ! $this->isCancelled() && $this->status !== AssetStatus::DIHAPUSKAN) {
            $warningDays = (int) Settings::get('warranty.warning_days');
            $today = now('Asia/Jakarta')->startOfDay();
            $endsOn = $this->warranty_ends_on->copy()->startOfDay();

            if ($endsOn->greaterThanOrEqualTo($today) && $today->diffInDays($endsOn) <= $warningDays) {
                $flags[] = 'GARANSI_HAMPIR_HABIS';
            }
        }

        return $flags;
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(AssetSubcategory::class, 'subcategory_id');
    }

    public function bmdCode(): BelongsTo
    {
        return $this->belongsTo(BmdCode::class, 'bmd_code_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function fundingSource(): BelongsTo
    {
        return $this->belongsTo(FundingSource::class, 'funding_source_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function parentAsset(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_asset_id');
    }

    public function childAssets(): HasMany
    {
        return $this->hasMany(self::class, 'parent_asset_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(AssetStatusHistory::class)->orderByDesc('id');
    }

    public function locationHistories(): HasMany
    {
        return $this->hasMany(AssetLocationHistory::class)->orderByDesc('started_at')->orderByDesc('id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable')->orderByDesc('id');
    }

    public function labelPrints(): HasMany
    {
        return $this->hasMany(LabelPrint::class)->orderByDesc('id');
    }

    public function receiptItems(): HasMany
    {
        return $this->hasMany(AssetReceiptItem::class, 'asset_id')->orderByDesc('id');
    }

    public function maintenanceSchedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class, 'asset_id')->orderBy('type');
    }
}
