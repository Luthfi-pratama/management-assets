<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Exceptions\InvalidAssetTransition;
use App\Models\Asset;
use App\Models\AssetStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Single authoritative gateway for changing an asset's operational status
 * (PRD §3.2, ARCHITECTURE §5.1). Every transition is validated against the
 * transition matrix, role guard, recorded in `asset_status_histories`, and audited.
 */
class AssetStatusService
{
    /**
     * Allowed status transitions indexed by source status value.
     *
     * @return array<string, list<AssetStatus>>
     */
    public static function transitionMap(): array
    {
        return [
            AssetStatus::TERDAFTAR_DRAFT->value => [
                AssetStatus::SIAP_PAKAI,
            ],
            AssetStatus::SIAP_PAKAI->value => [
                AssetStatus::DALAM_PERBAIKAN,
                AssetStatus::TIDAK_LAIK_PAKAI,
                AssetStatus::DALAM_MUTASI,
                AssetStatus::DIPINJAM,
                AssetStatus::DIUSULKAN_HAPUS,
            ],
            AssetStatus::DALAM_PERBAIKAN->value => [
                AssetStatus::SIAP_PAKAI,
                AssetStatus::TIDAK_LAIK_PAKAI,
            ],
            AssetStatus::TIDAK_LAIK_PAKAI->value => [
                AssetStatus::SIAP_PAKAI,
                AssetStatus::DALAM_PERBAIKAN,
                AssetStatus::DIUSULKAN_HAPUS,
            ],
            AssetStatus::DALAM_MUTASI->value => [
                AssetStatus::SIAP_PAKAI,
            ],
            AssetStatus::DIPINJAM->value => [
                AssetStatus::SIAP_PAKAI,
            ],
            AssetStatus::DIUSULKAN_HAPUS->value => [
                AssetStatus::DIHAPUSKAN,
                AssetStatus::SIAP_PAKAI,
                AssetStatus::TIDAK_LAIK_PAKAI,
            ],
            AssetStatus::DIHAPUSKAN->value => [],
        ];
    }

    /**
     * Record initial draft status history for a newly created asset.
     */
    public function initializeDraft(Asset $asset, User $by, string $reason = 'Pencatatan aset baru', ?Model $source = null): void
    {
        DB::transaction(function () use ($asset, $by, $reason, $source): void {
            if ($asset->status !== AssetStatus::TERDAFTAR_DRAFT) {
                $asset->forceFill([
                    'status' => AssetStatus::TERDAFTAR_DRAFT,
                ])->save();
            }

            AssetStatusHistory::query()->create([
                'asset_id' => $asset->id,
                'from_status' => null,
                'to_status' => AssetStatus::TERDAFTAR_DRAFT,
                'from_condition' => null,
                'to_condition' => $asset->condition ?? AssetCondition::BAIK,
                'reason' => $reason,
                'changed_by' => $by->id,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
            ]);
        });
    }

    /**
     * Transition an asset to a new operational status (and optionally update physical condition).
     *
     * @throws InvalidAssetTransition
     */
    public function transition(
        Asset $asset,
        AssetStatus $to,
        ?User $by,
        string $reason,
        ?Model $source = null,
        ?AssetCondition $condition = null,
    ): void {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidAssetTransition('Alasan perubahan status aset wajib diisi.');
        }

        if ($asset->isCancelled()) {
            throw new InvalidAssetTransition('Aset draf yang sudah dibatalkan tidak dapat diubah statusnya.');
        }

        $from = $asset->status;

        if (! $from instanceof AssetStatus) {
            $from = AssetStatus::from((string) $from);
        }

        $allowed = self::transitionMap()[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw new InvalidAssetTransition(
                sprintf(
                    'Transisi status dari %s ke %s tidak diperbolehkan.',
                    $from->label(),
                    $to->label(),
                )
            );
        }

        if ($from === AssetStatus::DIUSULKAN_HAPUS && $to !== AssetStatus::DIHAPUSKAN) {
            $proposalHistory = AssetStatusHistory::query()
                ->where('asset_id', $asset->id)
                ->where('to_status', AssetStatus::DIUSULKAN_HAPUS)
                ->latest('id')
                ->first();

            if ($proposalHistory !== null && $proposalHistory->from_status !== null && $proposalHistory->from_status !== $to) {
                throw new InvalidAssetTransition(
                    sprintf(
                        'Penolakan usulan penghapusan hanya dapat mengembalikan aset ke status sebelumnya (%s).',
                        $proposalHistory->from_status->label(),
                    )
                );
            }
        }

        if (
            in_array($from, [AssetStatus::DALAM_PERBAIKAN, AssetStatus::TIDAK_LAIK_PAKAI], true)
            && $to === AssetStatus::SIAP_PAKAI
            && $by !== null
            && ! $by->hasRole('TEKNISI_PEMELIHARAAN')
        ) {
            throw new InvalidAssetTransition(
                'Hanya Teknisi Pemeliharaan atau sistem yang dapat mengembalikan aset menjadi Siap Pakai.'
            );
        }

        DB::transaction(function () use ($asset, $from, $to, $by, $reason, $source, $condition): void {
            $fromCondition = $asset->condition instanceof AssetCondition
                ? $asset->condition
                : AssetCondition::from((string) $asset->condition);

            $toCondition = $condition ?? $fromCondition;

            $asset->forceFill([
                'status' => $to,
                'condition' => $toCondition,
            ])->save();

            AssetStatusHistory::query()->create([
                'asset_id' => $asset->id,
                'from_status' => $from,
                'to_status' => $to,
                'from_condition' => $fromCondition,
                'to_condition' => $toCondition,
                'reason' => $reason,
                'changed_by' => $by?->id,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
            ]);

            $activity = activity('asset')
                ->performedOn($asset)
                ->withProperties([
                    'old' => [
                        'status' => $from->value,
                        'condition' => $fromCondition->value,
                    ],
                    'attributes' => [
                        'status' => $to->value,
                        'condition' => $toCondition->value,
                    ],
                    'reason' => $reason,
                ]);

            if ($by !== null) {
                $activity->causedBy($by);
            }

            $activity->log(sprintf('Status aset diubah dari %s menjadi %s', $from->label(), $to->label()));
        });
    }

    /**
     * Update an asset's physical condition without changing its operational status.
     */
    public function updateCondition(
        Asset $asset,
        AssetCondition $condition,
        ?User $by,
        string $reason,
        ?Model $source = null,
    ): void {
        DB::transaction(function () use ($asset, $condition, $by, $reason, $source): void {
            $fromCondition = $asset->condition instanceof AssetCondition
                ? $asset->condition
                : AssetCondition::from((string) $asset->condition);

            if ($fromCondition === $condition) {
                return;
            }

            $asset->forceFill(['condition' => $condition])->save();

            AssetStatusHistory::query()->create([
                'asset_id' => $asset->id,
                'from_status' => $asset->status,
                'to_status' => $asset->status,
                'from_condition' => $fromCondition,
                'to_condition' => $condition,
                'reason' => trim($reason),
                'changed_by' => $by?->id,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
            ]);
        });
    }
}
