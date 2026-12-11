<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Models\Asset;
use App\Models\AssetLocationHistory;
use App\Models\Loan;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function __construct(
        private readonly NumberGenerator $numberGenerator,
        private readonly AssetStatusService $assetStatusService,
    ) {}

    /**
     * @param  array{starts_on: string, due_on: string, reason: string}  $data
     */
    public function request(Asset $asset, Room $borrowerRoom, User $requester, array $data): Loan
    {
        if ($asset->isCancelled() || $asset->status !== AssetStatus::SIAP_PAKAI) {
            throw ValidationException::withMessages([
                'asset_id' => 'Hanya aset berstatus Siap Pakai yang dapat dipinjam.',
            ]);
        }

        if ((int) $borrowerRoom->unit_id === (int) $asset->unit_id) {
            throw ValidationException::withMessages([
                'borrower_room_id' => 'Peminjaman hanya berlaku antar unit yang berbeda.',
            ]);
        }

        $loan = DB::transaction(function () use ($asset, $borrowerRoom, $requester, $data): Loan {
            return Loan::query()->create([
                'number' => $this->numberGenerator->generate('PJM', 'loans'),
                'asset_id' => $asset->id,
                'owner_unit_id' => $asset->unit_id,
                'borrower_unit_id' => $borrowerRoom->unit_id,
                'borrower_room_id' => $borrowerRoom->id,
                'requested_by' => $requester->id,
                'reason' => trim((string) $data['reason']),
                'starts_on' => $data['starts_on'],
                'due_on' => $data['due_on'],
                'status' => LoanStatus::DIAJUKAN,
            ]);
        });

        NotificationDispatcher::send(
            NotificationDispatcher::unitHeads($asset->unit_id),
            'loan.requested',
            [
                'title' => 'Permintaan Peminjaman Aset',
                'body' => sprintf('%s — %s diminta oleh unit %s.', $loan->number, $asset->name, $borrowerRoom->unit?->name ?? '-'),
                'url' => route('loans.show', $loan->id, false),
                'icon' => 'ArrowLeftRight',
                'variant' => 'info',
            ],
        );

        return $loan;
    }

    public function decide(Loan $loan, User $owner, bool $approve, ?string $reason = null): Loan
    {
        if ($loan->status !== LoanStatus::DIAJUKAN) {
            throw ValidationException::withMessages([
                'status' => 'Permintaan peminjaman ini sudah diputuskan.',
            ]);
        }

        $trimmed = trim((string) $reason);
        if (! $approve && mb_strlen($trimmed) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan wajib diisi minimal 10 karakter.',
            ]);
        }

        $updated = DB::transaction(function () use ($loan, $owner, $approve, $trimmed): Loan {
            $loan->forceFill([
                'status' => $approve ? LoanStatus::DISETUJUI : LoanStatus::DITOLAK,
                'decided_by' => $owner->id,
                'decided_at' => now(),
                'decision_reason' => $trimmed !== '' ? $trimmed : null,
            ])->save();

            return $loan->fresh();
        });

        NotificationDispatcher::send(
            $updated->requester,
            $approve ? 'loan.approved' : 'loan.rejected',
            [
                'title' => $approve ? 'Peminjaman Disetujui' : 'Peminjaman Ditolak',
                'body' => sprintf('Pengajuan peminjaman %s telah %s.', $updated->number, $approve ? 'disetujui' : 'ditolak'),
                'url' => route('loans.show', $updated->id, false),
                'icon' => 'ArrowLeftRight',
                'variant' => $approve ? 'success' : 'danger',
            ],
        );

        return $updated;
    }

    public function handOver(Loan $loan, User $actor): Loan
    {
        if ($loan->status !== LoanStatus::DISETUJUI) {
            throw ValidationException::withMessages([
                'status' => 'Peminjaman harus berstatus Disetujui sebelum diserahterimakan.',
            ]);
        }

        return DB::transaction(function () use ($loan, $actor): Loan {
            $asset = $loan->asset()->firstOrFail();

            $this->assetStatusService->transition(
                $asset,
                AssetStatus::DIPINJAM,
                $actor,
                sprintf('Aset dipinjamkan (%s).', $loan->number),
                $loan,
            );

            AssetLocationHistory::query()->create([
                'asset_id' => $asset->id,
                'room_id' => $loan->borrower_room_id,
                'unit_id' => $loan->borrower_unit_id,
                'started_at' => now(),
                'source_type' => $loan->getMorphClass(),
                'source_id' => $loan->id,
            ]);

            $loan->forceFill([
                'status' => LoanStatus::DIPINJAM,
                'handed_over_at' => now(),
            ])->save();

            return $loan->fresh();
        });
    }

    public function confirmReturn(Loan $loan, User $owner, AssetCondition $condition, ?string $notes = null): Loan
    {
        if ($loan->status !== LoanStatus::DIPINJAM) {
            throw ValidationException::withMessages([
                'status' => 'Hanya peminjaman aktif yang dapat dikonfirmasi pengembaliannya.',
            ]);
        }

        return DB::transaction(function () use ($loan, $owner, $condition, $notes): Loan {
            $asset = $loan->asset()->firstOrFail();

            AssetLocationHistory::query()
                ->where('asset_id', $asset->id)
                ->where('source_type', $loan->getMorphClass())
                ->where('source_id', $loan->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);

            $this->assetStatusService->transition(
                $asset,
                AssetStatus::SIAP_PAKAI,
                $owner,
                sprintf('Aset dikembalikan dari peminjaman %s.', $loan->number),
                $loan,
                $condition,
            );

            $loan->forceFill([
                'status' => LoanStatus::DIKEMBALIKAN,
                'returned_at' => now(),
                'return_condition' => $condition,
                'return_notes' => trim((string) $notes) !== '' ? trim((string) $notes) : null,
            ])->save();

            return $loan->fresh();
        });
    }

    public function cancel(Loan $loan, User $actor, string $reason): Loan
    {
        if (! in_array($loan->status, [LoanStatus::DIAJUKAN, LoanStatus::DISETUJUI], true)) {
            throw ValidationException::withMessages([
                'status' => 'Peminjaman yang sudah diserahkan atau selesai tidak dapat dibatalkan.',
            ]);
        }

        $loan->forceFill([
            'status' => LoanStatus::DIBATALKAN,
            'decision_reason' => trim($reason),
        ])->save();

        return $loan->fresh();
    }
}
