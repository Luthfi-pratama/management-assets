<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\DisposalFollowUpType;
use App\Enums\DisposalReasonType;
use App\Enums\DisposalStatus;
use App\Models\Asset;
use App\Models\Attachment;
use App\Models\Disposal;
use App\Models\DisposalItem;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisposalService
{
    public function __construct(
        private readonly NumberGenerator $numberGenerator,
        private readonly AssetStatusService $assetStatusService,
        private readonly ApprovalService $approvalService,
        private readonly DepreciationCalculator $depreciationCalculator,
    ) {}

    /**
     * @param  array{asset_ids: list<int>, reason_type: string, description: string}  $data
     */
    public function createDraft(User $admin, array $data, ?UploadedFile $attachment = null): Disposal
    {
        $assetIds = array_values(array_unique(array_map('intval', $data['asset_ids'])));
        $assets = Asset::query()->whereIn('id', $assetIds)->get();

        if ($assets->count() !== count($assetIds)) {
            throw ValidationException::withMessages([
                'asset_ids' => 'Sebagian aset tidak ditemukan.',
            ]);
        }

        foreach ($assets as $asset) {
            if ($asset->isCancelled() || ! in_array($asset->status, [AssetStatus::SIAP_PAKAI, AssetStatus::TIDAK_LAIK_PAKAI], true)) {
                throw ValidationException::withMessages([
                    'asset_ids' => sprintf(
                        'Aset %s (%s) berstatus %s dan tidak dapat diusulkan hapus.',
                        $asset->inventory_code,
                        $asset->name,
                        $asset->status->label(),
                    ),
                ]);
            }
        }

        return DB::transaction(function () use ($admin, $data, $assets, $attachment): Disposal {
            $totalValue = (float) $assets->sum('acquisition_value');
            $threshold = (float) Settings::get('approval.management_threshold', 100_000_000);

            $disposal = Disposal::query()->create([
                'number' => $this->numberGenerator->generate('HPS', 'disposals'),
                'reason_type' => DisposalReasonType::from((string) $data['reason_type']),
                'description' => trim((string) $data['description']),
                'status' => DisposalStatus::DRAF,
                'requires_management' => $totalValue >= $threshold,
                'proposed_by' => $admin->id,
            ]);

            foreach ($assets as $asset) {
                $dep = $this->depreciationCalculator->bookValueAt($asset, now('Asia/Jakarta'));
                DisposalItem::query()->create([
                    'disposal_id' => $disposal->id,
                    'asset_id' => $asset->id,
                    'previous_status' => $asset->status,
                    'book_value_at_proposal' => $dep['book_value'],
                ]);
            }

            if ($attachment !== null) {
                $this->storeAttachment($disposal, $attachment, AttachmentCategory::BERITA_ACARA, $admin);
            }

            return $disposal->fresh('items.asset');
        });
    }

    public function requestRecommendations(Disposal $disposal, User $admin): Disposal
    {
        if ($disposal->status !== DisposalStatus::DRAF) {
            throw ValidationException::withMessages([
                'status' => 'Hanya draf usulan yang dapat dikirim untuk rekomendasi teknis.',
            ]);
        }

        $disposal->loadMissing('items.asset.subcategory');

        $updated = DB::transaction(function () use ($disposal, $admin): Disposal {
            foreach ($disposal->items as $item) {
                if ($item->asset && $item->asset->status !== AssetStatus::DIUSULKAN_HAPUS) {
                    $this->assetStatusService->transition(
                        $item->asset,
                        AssetStatus::DIUSULKAN_HAPUS,
                        $admin,
                        sprintf('Usulan penghapusan %s meminta rekomendasi teknis.', $disposal->number),
                        $disposal,
                    );
                }
            }

            $disposal->forceFill([
                'status' => DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS,
            ])->save();

            return $disposal->fresh('items.asset.subcategory');
        });

        $fields = $updated->items
            ->map(fn (DisposalItem $i) => $i->asset?->subcategory?->technician_field)
            ->filter()
            ->unique(fn ($f) => $f->value);

        $recipients = collect();
        foreach ($fields as $field) {
            $recipients = $recipients->merge(NotificationDispatcher::techniciansOf($field));
        }

        NotificationDispatcher::send($recipients->unique('id'), 'disposal.recommend_requested', [
            'title' => 'Permintaan Rekomendasi Teknis Penghapusan',
            'body' => sprintf('%s (%d aset) menunggu rekomendasi teknis.', $updated->number, $updated->items->count()),
            'url' => route('disposals.show', $updated->id, false),
            'icon' => 'ArchiveX',
            'variant' => 'warning',
        ]);

        return $updated;
    }

    public function recommendItem(DisposalItem $item, User $technician, string $recommendation, ?UploadedFile $attachment = null): DisposalItem
    {
        $disposal = $item->disposal()->firstOrFail();

        if ($disposal->status !== DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS) {
            throw ValidationException::withMessages([
                'recommendation' => 'Rekomendasi teknis hanya dapat diisi saat status Menunggu Rekomendasi Teknis.',
            ]);
        }

        return DB::transaction(function () use ($item, $technician, $recommendation, $attachment): DisposalItem {
            $item->forceFill([
                'technical_recommendation' => trim($recommendation),
                'recommended_by' => $technician->id,
                'recommended_at' => now(),
            ])->save();

            if ($attachment !== null) {
                $this->storeAttachment($item, $attachment, AttachmentCategory::BERITA_ACARA, $technician);
            }

            return $item->fresh();
        });
    }

    public function submit(Disposal $disposal, User $admin): Disposal
    {
        $allowedFrom = [DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS];
        if ($disposal->reason_type === DisposalReasonType::HILANG) {
            $allowedFrom[] = DisposalStatus::DRAF;
        }

        if (! in_array($disposal->status, $allowedFrom, true)) {
            throw ValidationException::withMessages([
                'status' => 'Usulan penghapusan belum siap diajukan untuk persetujuan.',
            ]);
        }

        $disposal->loadMissing('items.asset');

        if ($disposal->reason_type !== DisposalReasonType::HILANG) {
            $missing = $disposal->items->first(fn (DisposalItem $i): bool => trim((string) $i->technical_recommendation) === '');
            if ($missing !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Seluruh item aset wajib memiliki rekomendasi teknis sebelum diajukan.',
                ]);
            }
        }

        $submitted = DB::transaction(function () use ($disposal, $admin): Disposal {
            foreach ($disposal->items as $item) {
                if ($item->asset && $item->asset->status !== AssetStatus::DIUSULKAN_HAPUS) {
                    $this->assetStatusService->transition(
                        $item->asset,
                        AssetStatus::DIUSULKAN_HAPUS,
                        $admin,
                        sprintf('Usulan penghapusan %s diajukan.', $disposal->number),
                        $disposal,
                    );
                }
            }

            $totalValue = (float) $disposal->items->sum(fn (DisposalItem $i): float => (float) ($i->asset?->acquisition_value ?? 0));
            $steps = $this->approvalService->createSteps($disposal, $totalValue);

            $disposal->forceFill([
                'status' => DisposalStatus::DIAJUKAN,
                'requires_management' => $steps->count() > 1,
            ])->save();

            return $disposal->fresh();
        });

        NotificationDispatcher::send(
            NotificationDispatcher::usersWithRole('PEJABAT_PERSETUJUAN'),
            'disposal.pending_approval',
            [
                'title' => 'Persetujuan Penghapusan Aset Menunggu',
                'body' => sprintf('%s (%d aset) menunggu persetujuan Pejabat.', $submitted->number, $submitted->items()->count()),
                'url' => route('approvals.index', [], false),
                'icon' => 'Stamp',
                'variant' => 'warning',
            ],
        );

        return $submitted;
    }

    /**
     * @param  array{sk_number: string, sk_date: string, follow_up_type: string, follow_up_notes?: string|null}  $data
     */
    public function finalizeWithSk(Disposal $disposal, User $admin, array $data, UploadedFile $skFile): Disposal
    {
        if ($disposal->status !== DisposalStatus::DISETUJUI || $disposal->finalized_at !== null) {
            throw ValidationException::withMessages([
                'status' => 'SK Penghapusan hanya dapat dicatat untuk usulan yang sudah Disetujui dan belum difinalisasi.',
            ]);
        }

        $disposal->loadMissing('items.asset');

        return DB::transaction(function () use ($disposal, $admin, $data, $skFile): Disposal {
            $disposal->forceFill([
                'sk_number' => trim((string) $data['sk_number']),
                'sk_date' => $data['sk_date'],
                'follow_up_type' => DisposalFollowUpType::from((string) $data['follow_up_type']),
                'follow_up_notes' => trim((string) ($data['follow_up_notes'] ?? '')) ?: null,
                'finalized_at' => now(),
            ])->save();

            $this->storeAttachment($disposal, $skFile, AttachmentCategory::BERITA_ACARA, $admin);

            foreach ($disposal->items as $item) {
                if ($item->asset && $item->asset->status !== AssetStatus::DIHAPUSKAN) {
                    $this->assetStatusService->transition(
                        $item->asset,
                        AssetStatus::DIHAPUSKAN,
                        null,
                        sprintf('Dihapuskan berdasarkan SK No. %s tanggal %s.', $disposal->sk_number, $disposal->sk_date?->format('d/m/Y') ?? $data['sk_date']),
                        $disposal,
                    );

                    MaintenanceSchedule::query()
                        ->where('asset_id', $item->asset_id)
                        ->update(['is_active' => false]);
                }
            }

            return $disposal->fresh();
        });
    }

    private function storeAttachment($model, UploadedFile $file, AttachmentCategory $category, User $by): Attachment
    {
        $path = $file->store('attachments/disposals', 'local');

        return Attachment::query()->create([
            'attachable_type' => $model->getMorphClass(),
            'attachable_id' => $model->getKey(),
            'category' => $category,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'uploaded_by' => $by->id,
        ]);
    }
}
