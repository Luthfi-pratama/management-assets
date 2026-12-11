<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\DisposalFollowUpType;
use App\Enums\DisposalReasonType;
use App\Enums\DisposalStatus;
use App\Models\Concerns\HasAuditLog;
use App\Services\AssetStatusService;
use App\Services\NotificationDispatcher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Disposal extends Model
{
    use HasAuditLog, HasFactory;

    protected $fillable = [
        'number',
        'reason_type',
        'description',
        'status',
        'requires_management',
        'proposed_by',
        'sk_number',
        'sk_date',
        'follow_up_type',
        'follow_up_notes',
        'finalized_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => DisposalStatus::DRAF->value,
        'requires_management' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason_type' => DisposalReasonType::class,
            'status' => DisposalStatus::class,
            'requires_management' => 'boolean',
            'sk_date' => 'date:Y-m-d',
            'follow_up_type' => DisposalFollowUpType::class,
            'finalized_at' => 'datetime',
        ];
    }

    protected function auditLogName(): string
    {
        return 'disposal';
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DisposalItem::class, 'disposal_id');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->orderBy('sequence');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function handleApprovalCompleted(User $approver): void
    {
        $this->forceFill(['status' => DisposalStatus::DISETUJUI])->save();

        NotificationDispatcher::send(
            NotificationDispatcher::usersWithRole('ADMIN_ASET'),
            'disposal.approved',
            [
                'title' => 'Usulan Penghapusan Disetujui',
                'body' => sprintf('%s telah disetujui. Silakan lengkapi SK Penghapusan untuk finalisasi.', $this->number),
                'url' => route('disposals.show', $this->id, false),
                'icon' => 'ArchiveX',
                'variant' => 'success',
            ],
        );
    }

    public function handleApprovalRejected(User $approver, string $reason): void
    {
        $statusService = app(AssetStatusService::class);
        $this->loadMissing('items.asset');

        foreach ($this->items as $item) {
            if ($item->asset && $item->asset->status === AssetStatus::DIUSULKAN_HAPUS) {
                $statusService->transition(
                    $item->asset,
                    $item->previous_status ?? AssetStatus::SIAP_PAKAI,
                    $approver,
                    sprintf('Usulan penghapusan %s ditolak: %s', $this->number, $reason),
                    $this,
                );
            }
        }

        $this->forceFill(['status' => DisposalStatus::DITOLAK])->save();

        NotificationDispatcher::send(
            $this->proposer,
            'disposal.rejected',
            [
                'title' => 'Usulan Penghapusan Ditolak',
                'body' => sprintf('%s ditolak: %s', $this->number, $reason),
                'url' => route('disposals.show', $this->id, false),
                'icon' => 'XCircle',
                'variant' => 'danger',
            ],
        );
    }
}
