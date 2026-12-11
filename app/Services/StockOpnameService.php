<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\DisposalReasonType;
use App\Enums\StockOpnameFollowUp;
use App\Enums\StockOpnameItemResult;
use App\Enums\StockOpnameStatus;
use App\Models\Asset;
use App\Models\Room;
use App\Models\StockOpname;
use App\Models\StockOpnameFinding;
use App\Models\StockOpnameItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    public function __construct(
        private readonly NumberGenerator $numberGenerator,
        private readonly AssetStatusService $assetStatusService,
        private readonly MutationService $mutationService,
        private readonly DisposalService $disposalService,
    ) {}

    /**
     * @param  array{name: string, period_start: string, period_end: string, scope?: array{unit_ids?: list<int>, room_ids?: list<int>, category_ids?: list<int>}}  $data
     */
    public function create(User $admin, array $data): StockOpname
    {
        return StockOpname::query()->create([
            'number' => $this->numberGenerator->generate('SO', 'stock_opnames'),
            'name' => trim((string) $data['name']),
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'scope' => $data['scope'] ?? [],
            'status' => StockOpnameStatus::DRAF,
            'created_by' => $admin->id,
        ]);
    }

    public function start(StockOpname $opname, User $admin): StockOpname
    {
        if ($opname->status !== StockOpnameStatus::DRAF) {
            throw ValidationException::withMessages([
                'status' => 'Hanya sesi berstatus Draf yang dapat dimulai.',
            ]);
        }

        $scope = $opname->scope ?? [];
        $unitIds = array_values(array_map('intval', $scope['unit_ids'] ?? []));
        $roomIds = array_values(array_map('intval', $scope['room_ids'] ?? []));
        $categoryIds = array_values(array_map('intval', $scope['category_ids'] ?? []));

        // Enforce at most 1 BERJALAN session per unit
        $runningSessions = StockOpname::query()
            ->where('status', StockOpnameStatus::BERJALAN->value)
            ->where('id', '!=', $opname->id)
            ->get();

        foreach ($runningSessions as $running) {
            $runningUnits = array_values(array_map('intval', $running->scope['unit_ids'] ?? []));
            if ($unitIds === [] || $runningUnits === [] || array_intersect($unitIds, $runningUnits) !== []) {
                throw ValidationException::withMessages([
                    'status' => sprintf('Sudah ada sesi stock opname yang berjalan (%s) untuk unit dalam cakupan ini.', $running->number),
                ]);
            }
        }

        $assetsQuery = Asset::query()
            ->whereNull('cancelled_at')
            ->whereNotIn('status', [AssetStatus::DIHAPUSKAN->value, AssetStatus::TERDAFTAR_DRAFT->value]);

        if ($unitIds !== []) {
            $assetsQuery->whereIn('unit_id', $unitIds);
        }
        if ($roomIds !== []) {
            $assetsQuery->whereIn('room_id', $roomIds);
        }
        if ($categoryIds !== []) {
            $assetsQuery->whereHas('subcategory', fn ($q) => $q->whereIn('category_id', $categoryIds));
        }

        $assets = $assetsQuery->get(['id', 'room_id']);

        if ($assets->isEmpty()) {
            throw ValidationException::withMessages([
                'status' => 'Tidak ada aset yang memenuhi cakupan sesi ini.',
            ]);
        }

        return DB::transaction(function () use ($opname, $assets): StockOpname {
            foreach ($assets as $asset) {
                StockOpnameItem::query()->create([
                    'stock_opname_id' => $opname->id,
                    'asset_id' => $asset->id,
                    'expected_room_id' => $asset->room_id,
                    'result' => StockOpnameItemResult::BELUM_DICEK,
                    'label_ok' => true,
                    'follow_up' => StockOpnameFollowUp::TIDAK_ADA,
                ]);
            }

            $opname->forceFill(['status' => StockOpnameStatus::BERJALAN])->save();

            return $opname->fresh();
        });
    }

    public function checkItem(
        StockOpname $opname,
        User $checker,
        string $codeOrQr,
        int $foundRoomId,
        AssetCondition $conditionFound,
        bool $labelOk,
    ): StockOpnameItem {
        if ($opname->status !== StockOpnameStatus::BERJALAN) {
            throw ValidationException::withMessages([
                'code' => 'Pengecekan hanya dapat dilakukan saat sesi berstatus Berjalan.',
            ]);
        }

        $code = $this->extractCode($codeOrQr);
        $asset = Asset::query()->where('inventory_code', $code)->first();

        if ($asset === null) {
            throw ValidationException::withMessages([
                'code' => 'Aset tidak termasuk cakupan sesi ini.',
            ]);
        }

        /** @var StockOpnameItem|null $item */
        $item = $opname->items()->where('asset_id', $asset->id)->first();
        if ($item === null) {
            throw ValidationException::withMessages([
                'code' => 'Aset tidak termasuk cakupan sesi ini.',
            ]);
        }

        if (! $checker->can('asset.view_all')) {
            $userUnitIds = array_map('intval', $checker->units()->pluck('units.id')->all());
            if (! in_array((int) $asset->unit_id, $userUnitIds, true)) {
                throw new AuthorizationException('Anda hanya dapat mengecek aset pada unit Anda sendiri.');
            }
        }

        $result = $foundRoomId === (int) $item->expected_room_id
            ? StockOpnameItemResult::SESUAI
            : StockOpnameItemResult::LOKASI_LAIN;

        $item->forceFill([
            'found_room_id' => $foundRoomId,
            'result' => $result,
            'condition_found' => $conditionFound,
            'label_ok' => $labelOk,
            'checked_by' => $checker->id,
            'checked_at' => now(),
        ])->save();

        return $item->fresh(['asset', 'expectedRoom', 'foundRoom']);
    }

    public function addFinding(
        StockOpname $opname,
        User $checker,
        int $roomId,
        string $description,
        ?UploadedFile $photo = null,
    ): StockOpnameFinding {
        if ($opname->status !== StockOpnameStatus::BERJALAN) {
            throw ValidationException::withMessages([
                'description' => 'Temuan hanya dapat dicatat saat sesi berstatus Berjalan.',
            ]);
        }

        $path = $photo?->store("stock-opnames/{$opname->id}/findings", 'local');

        return StockOpnameFinding::query()->create([
            'stock_opname_id' => $opname->id,
            'room_id' => $roomId,
            'description' => trim($description),
            'photo_path' => $path,
            'created_by' => $checker->id,
        ]);
    }

    public function startReconciliation(StockOpname $opname, User $admin): StockOpname
    {
        if ($opname->status !== StockOpnameStatus::BERJALAN) {
            throw ValidationException::withMessages([
                'status' => 'Hanya sesi Berjalan yang dapat masuk ke tahap Rekonsiliasi.',
            ]);
        }

        return DB::transaction(function () use ($opname): StockOpname {
            $opname->items()
                ->where('result', StockOpnameItemResult::BELUM_DICEK->value)
                ->update(['result' => StockOpnameItemResult::TIDAK_DITEMUKAN->value]);

            $opname->forceFill(['status' => StockOpnameStatus::REKONSILIASI])->save();

            return $opname->fresh();
        });
    }

    public function setFollowUp(
        StockOpnameItem $item,
        User $admin,
        StockOpnameFollowUp $followUp,
        bool $updateCondition = false,
    ): StockOpnameItem {
        $opname = $item->stockOpname()->firstOrFail();

        if ($opname->status !== StockOpnameStatus::REKONSILIASI) {
            throw ValidationException::withMessages([
                'follow_up' => 'Tindak lanjut hanya dapat ditetapkan pada tahap Rekonsiliasi.',
            ]);
        }

        return DB::transaction(function () use ($item, $opname, $admin, $followUp, $updateCondition): StockOpnameItem {
            $asset = $item->asset()->firstOrFail();
            $ref = $item->follow_up_ref;

            if ($followUp === StockOpnameFollowUp::MUTASI && $item->found_room_id && $asset->status === AssetStatus::SIAP_PAKAI) {
                $foundRoom = Room::query()->findOrFail($item->found_room_id);
                $mutation = $this->mutationService->request(
                    $asset,
                    $foundRoom,
                    $admin,
                    "Tindak lanjut hasil stock opname {$opname->number}.",
                );
                $ref = $mutation->number;
            } elseif (
                $followUp === StockOpnameFollowUp::USULAN_HAPUS
                && in_array($asset->status, [AssetStatus::SIAP_PAKAI, AssetStatus::TIDAK_LAIK_PAKAI], true)
            ) {
                $disposal = $this->disposalService->createDraft($admin, [
                    'asset_ids' => [$asset->id],
                    'reason_type' => DisposalReasonType::HILANG->value,
                    'description' => "Aset tidak ditemukan pada stock opname {$opname->number}.",
                ]);
                $ref = $disposal->number;
            } elseif ($followUp === StockOpnameFollowUp::CETAK_ULANG_LABEL) {
                $ref = "LABEL:{$asset->inventory_code}";
            }

            if ($updateCondition && $item->condition_found !== null && $asset->condition !== $item->condition_found) {
                $this->assetStatusService->updateCondition(
                    $asset,
                    $item->condition_found,
                    $admin,
                    "Hasil stock opname {$opname->number}",
                    $opname,
                );
            }

            $item->forceFill([
                'follow_up' => $followUp,
                'follow_up_ref' => $ref,
            ])->save();

            return $item->fresh();
        });
    }

    public function close(StockOpname $opname, User $admin): StockOpname
    {
        if ($opname->status !== StockOpnameStatus::REKONSILIASI) {
            throw ValidationException::withMessages([
                'status' => 'Hanya sesi Rekonsiliasi yang dapat ditutup.',
            ]);
        }

        $unresolved = $opname->items()
            ->where(function ($q): void {
                $q->where('result', '!=', StockOpnameItemResult::SESUAI->value)
                    ->orWhere('label_ok', false);
            })
            ->where('follow_up', StockOpnameFollowUp::TIDAK_ADA->value)
            ->count();

        if ($unresolved > 0) {
            throw ValidationException::withMessages([
                'status' => sprintf('Masih terdapat %d item selisih atau label rusak yang belum memiliki tindak lanjut.', $unresolved),
            ]);
        }

        $opname->forceFill([
            'status' => StockOpnameStatus::DITUTUP,
            'closed_by' => $admin->id,
            'closed_at' => now(),
        ])->save();

        return $opname->fresh();
    }

    public function sign(StockOpname $opname, User $signer): StockOpname
    {
        if ($opname->status !== StockOpnameStatus::DITUTUP) {
            throw ValidationException::withMessages([
                'status' => 'Berita Acara hanya dapat ditandatangani setelah sesi ditutup.',
            ]);
        }

        $opname->forceFill([
            'signed_by' => $signer->id,
            'signed_at' => now(),
        ])->save();

        return $opname->fresh();
    }

    private function extractCode(string $raw): string
    {
        $trimmed = trim($raw);
        if (str_contains($trimmed, '/a/')) {
            $parts = explode('/a/', $trimmed);

            return urldecode(trim((string) end($parts), '/'));
        }

        return $trimmed;
    }
}
