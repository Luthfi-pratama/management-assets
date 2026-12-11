<?php

namespace App\Models;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceType;
use App\Models\Concerns\HasAuditLog;
use App\Support\Settings;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
            'last_warranty_warned_on' => 'date:Y-m-d',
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

        $query->where(function (Builder $q) use ($unitIds): void {
            $ids = $unitIds === [] ? [-1] : $unitIds;
            $q->whereIn('unit_id', $ids)
                ->orWhereHas('loans', function (Builder $lq) use ($ids): void {
                    $lq->where('status', LoanStatus::DIPINJAM->value)
                        ->whereIn('borrower_unit_id', $ids);
                });
        });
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
        if ($this->isCancelled() || $this->status === AssetStatus::DIHAPUSKAN) {
            return [];
        }

        $flags = [];
        $today = now('Asia/Jakarta')->startOfDay();
        $dueThreshold = $today->copy()->addDays(30);

        $schedules = $this->relationLoaded('maintenanceSchedules')
            ? $this->maintenanceSchedules
            : $this->maintenanceSchedules()->where('is_active', true)->get();

        foreach ($schedules as $schedule) {
            if (! $schedule->is_active || $schedule->next_due_on === null) {
                continue;
            }

            $due = $schedule->next_due_on->copy()->startOfDay();

            if ($schedule->type === MaintenanceType::KALIBRASI) {
                if ($due->lt($today)) {
                    $flags[] = 'KALIBRASI_KEDALUWARSA';
                } elseif ($due->lte($dueThreshold)) {
                    $flags[] = 'PERLU_KALIBRASI';
                }
            } elseif ($schedule->type === MaintenanceType::PM) {
                if ($due->lte($dueThreshold)) {
                    $flags[] = 'PERLU_SERVIS';
                }
            }
        }

        $warningDays = (int) Settings::get('warranty.warning_days', 60);

        if ($this->warranty_ends_on !== null) {
            $endsOn = $this->warranty_ends_on->copy()->startOfDay();

            if ($endsOn->greaterThanOrEqualTo($today) && $today->diffInDays($endsOn) <= $warningDays) {
                $flags[] = 'GARANSI_HAMPIR_HABIS';
            }
        }

        $contracts = $this->relationLoaded('serviceContracts')
            ? $this->serviceContracts
            : $this->serviceContracts()->where('is_active', true)->get();

        foreach ($contracts as $contract) {
            if (! $contract->is_active || $contract->ends_on === null) {
                continue;
            }
            $contractEnd = $contract->ends_on->copy()->startOfDay();
            if ($contractEnd->greaterThanOrEqualTo($today) && $today->diffInDays($contractEnd) <= $warningDays) {
                $flags[] = 'GARANSI_HAMPIR_HABIS';
                break;
            }
        }

        return array_values(array_unique($flags));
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

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class, 'asset_id')->orderByDesc('performed_on');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'asset_id')->orderByDesc('id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'asset_id')->orderByDesc('id');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(Mutation::class, 'asset_id')->orderByDesc('id');
    }

    public function serviceContracts(): BelongsToMany
    {
        return $this->belongsToMany(ServiceContract::class, 'asset_service_contract')->withTimestamps();
    }
}
