<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\MutationStatus;
use App\Models\Asset;
use App\Models\AssetLocationHistory;
use App\Models\Mutation;
use App\Models\Room;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MutationService
{
    public function __construct(
        private readonly NumberGenerator $numberGenerator,
        private readonly AssetStatusService $assetStatusService,
        private readonly ApprovalService $approvalService,
    ) {}

    public function request(Asset $asset, Room $toRoom, User $requester, string $reason): Mutation
    {
        if ($asset->isCancelled() || $asset->status !== AssetStatus::SIAP_PAKAI) {
            throw ValidationException::withMessages([
                'asset_id' => 'Hanya aset berstatus Siap Pakai yang dapat diajukan mutasi.',
            ]);
        }

        if ((int) $toRoom->id === (int) $asset->room_id) {
            throw ValidationException::withMessages([
                'to_room_id' => 'Ruangan tujuan harus berbeda dengan ruangan asal.',
            ]);
        }

        $isCrossUnit = (int) $toRoom->unit_id !== (int) $asset->unit_id;
        $threshold = (float) Settings::get('approval.management_threshold', 100_000_000);
        $requiresManagement = $isCrossUnit && (float) $asset->acquisition_value >= $threshold;

        $mutation = DB::transaction(function () use ($asset, $toRoom, $requester, $reason, $isCrossUnit, $requiresManagement): Mutation {
            return Mutation::query()->create([
                'number' => $this->numberGenerator->generate('MUT', 'mutations'),
                'asset_id' => $asset->id,
                'from_room_id' => $asset->room_id,
                'from_unit_id' => $asset->unit_id,
                'to_room_id' => $toRoom->id,
                'to_unit_id' => $toRoom->unit_id,
                'reason' => trim($reason),
                'is_cross_unit' => $isCrossUnit,
                'requires_management' => $requiresManagement,
                'status' => MutationStatus::DIAJUKAN,
                'requested_by' => $requester->id,
                'previous_status' => $asset->status,
            ]);
        });

        NotificationDispatcher::send(
            NotificationDispatcher::usersWithRole('ADMIN_ASET'),
            'mutation.requested',
            [
                'title' => 'Pengajuan Mutasi Aset Baru',
                'body' => sprintf('%s — %s (%s)', $mutation->number, $asset->name, $isCrossUnit ? 'Lintas Unit' : 'Satu Unit'),
                'url' => route('mutations.show', $mutation->id, false),
                'icon' => 'Truck',
                'variant' => 'info',
            ],
        );

        return $mutation;
    }

    public function process(Mutation $mutation, User $admin): Mutation
    {
        if ($mutation->status !== MutationStatus::DIAJUKAN || $mutation->processed_at !== null) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan mutasi ini sudah diproses.',
            ]);
        }

        $asset = $mutation->asset()->firstOrFail();

        if ($asset->status !== AssetStatus::SIAP_PAKAI) {
            throw ValidationException::withMessages([
                'status' => 'Aset tidak lagi berstatus Siap Pakai.',
            ]);
        }

        $processed = DB::transaction(function () use ($mutation, $admin, $asset): Mutation {
            $this->assetStatusService->transition(
                $asset,
                AssetStatus::DALAM_MUTASI,
                $admin,
                sprintf('Mutasi %s diproses.', $mutation->number),
                $mutation,
            );

            if ($mutation->is_cross_unit) {
                $this->approvalService->createSteps($mutation, (float) $asset->acquisition_value);
                $mutation->forceFill([
                    'processed_by' => $admin->id,
                    'processed_at' => now(),
                ])->save();
            } else {
                $mutation->forceFill([
                    'status' => MutationStatus::DISETUJUI,
                    'processed_by' => $admin->id,
                    'processed_at' => now(),
                ])->save();
            }

            return $mutation->fresh();
        });

        if ($processed->is_cross_unit) {
            NotificationDispatcher::send(
                NotificationDispatcher::usersWithRole('PEJABAT_PERSETUJUAN'),
                'mutation.pending_approval',
                [
                    'title' => 'Persetujuan Mutasi Menunggu',
                    'body' => sprintf('%s — %s menunggu persetujuan Pejabat.', $processed->number, $asset->name),
                    'url' => route('approvals.index', [], false),
                    'icon' => 'Stamp',
                    'variant' => 'warning',
                ],
            );
        } else {
            NotificationDispatcher::send(
                NotificationDispatcher::unitHeads($processed->to_unit_id),
                'mutation.ready_to_receive',
                [
                    'title' => 'Mutasi Siap Diterima',
                    'body' => sprintf('%s — %s siap dikonfirmasi penerimaannya.', $processed->number, $asset->name),
                    'url' => route('mutations.show', $processed->id, false),
                    'icon' => 'Truck',
                    'variant' => 'info',
                ],
            );
        }

        return $processed;
    }

    public function receive(Mutation $mutation, User $receiver): Mutation
    {
        if ($mutation->status !== MutationStatus::DISETUJUI) {
            throw ValidationException::withMessages([
                'status' => 'Mutasi belum berstatus Disetujui untuk serah terima.',
            ]);
        }

        return DB::transaction(function () use ($mutation, $receiver): Mutation {
            $asset = $mutation->asset()->firstOrFail();

            AssetLocationHistory::query()
                ->where('asset_id', $asset->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);

            $asset->forceFill([
                'room_id' => $mutation->to_room_id,
                'unit_id' => $mutation->to_unit_id,
            ])->save();

            AssetLocationHistory::query()->create([
                'asset_id' => $asset->id,
                'room_id' => $mutation->to_room_id,
                'unit_id' => $mutation->to_unit_id,
                'started_at' => now(),
                'source_type' => $mutation->getMorphClass(),
                'source_id' => $mutation->id,
            ]);

            $this->assetStatusService->transition(
                $asset,
                AssetStatus::SIAP_PAKAI,
                $receiver,
                sprintf('Mutasi %s diterima di unit tujuan.', $mutation->number),
                $mutation,
            );

            $mutation->forceFill([
                'status' => MutationStatus::DITERIMA,
                'received_by' => $receiver->id,
                'received_at' => now(),
            ])->save();

            return $mutation->fresh();
        });
    }

    public function cancel(Mutation $mutation, User $actor, string $reason): Mutation
    {
        if (! in_array($mutation->status, [MutationStatus::DIAJUKAN, MutationStatus::DISETUJUI], true)) {
            throw ValidationException::withMessages([
                'status' => 'Mutasi yang sudah selesai atau ditolak tidak dapat dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($mutation, $actor, $reason): Mutation {
            $asset = $mutation->asset()->firstOrFail();

            if ($asset->status === AssetStatus::DALAM_MUTASI) {
                $this->assetStatusService->transition(
                    $asset,
                    AssetStatus::SIAP_PAKAI,
                    $actor,
                    sprintf('Mutasi %s dibatalkan: %s', $mutation->number, trim($reason)),
                    $mutation,
                );
            }

            $mutation->forceFill([
                'status' => MutationStatus::DIBATALKAN,
                'cancelled_reason' => trim($reason),
            ])->save();

            return $mutation->fresh();
        });
    }
}
