<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\MutationStatus;
use App\Models\Concerns\HasAuditLog;
use App\Services\AssetStatusService;
use App\Services\NotificationDispatcher;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Mutation extends Model
{
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'asset_id',
        'from_room_id',
        'from_unit_id',
        'to_room_id',
        'to_unit_id',
        'reason',
        'is_cross_unit',
        'requires_management',
        'status',
        'requested_by',
        'processed_by',
        'processed_at',
        'previous_status',
        'received_by',
        'received_at',
        'cancelled_reason',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => MutationStatus::DIAJUKAN->value,
        'is_cross_unit' => false,
        'requires_management' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_cross_unit' => 'boolean',
            'requires_management' => 'boolean',
            'status' => MutationStatus::class,
            'previous_status' => AssetStatus::class,
            'processed_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    protected function auditLogName(): string
    {
        return 'mutation';
    }

    /**
     * @param  Builder<Mutation>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if ($user->can('asset.view_all')) {
            return;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        $query->where(function (Builder $q) use ($unitIds, $user): void {
            $q->where('requested_by', $user->id);
            if ($unitIds !== []) {
                $q->orWhereIn('from_unit_id', $unitIds)
                    ->orWhereIn('to_unit_id', $unitIds);
            }
        });
    }

    public function requesterId(): int
    {
        return (int) $this->requested_by;
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function fromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'from_room_id');
    }

    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'from_unit_id');
    }

    public function toRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'to_room_id');
    }

    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'to_unit_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->orderBy('sequence');
    }

    public function handleApprovalCompleted(User $approver): void
    {
        $this->forceFill([
            'status' => MutationStatus::DISETUJUI,
        ])->save();

        NotificationDispatcher::send(
            NotificationDispatcher::unitHeads($this->to_unit_id),
            'mutation.ready_to_receive',
            [
                'title' => 'Mutasi Disetujui & Siap Diterima',
                'body' => sprintf('%s telah disetujui dan siap dikonfirmasi penerimaannya.', $this->number),
                'url' => route('mutations.show', $this->id, false),
                'icon' => 'Truck',
                'variant' => 'success',
            ],
        );
    }

    public function handleApprovalRejected(User $approver, string $reason): void
    {
        $asset = $this->asset()->first();
        if ($asset && $asset->status === AssetStatus::DALAM_MUTASI) {
            app(AssetStatusService::class)->transition(
                $asset,
                $this->previous_status ?? AssetStatus::SIAP_PAKAI,
                $approver,
                sprintf('Mutasi %s ditolak: %s', $this->number, $reason),
                $this,
            );
        }

        $this->forceFill([
            'status' => MutationStatus::DITOLAK,
            'cancelled_reason' => $reason,
        ])->save();

        NotificationDispatcher::send(
            $this->requester,
            'mutation.rejected',
            [
                'title' => 'Pengajuan Mutasi Ditolak',
                'body' => sprintf('%s ditolak: %s', $this->number, $reason),
                'url' => route('mutations.show', $this->id, false),
                'icon' => 'XCircle',
                'variant' => 'danger',
            ],
        );
    }
}
