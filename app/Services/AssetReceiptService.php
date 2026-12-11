<?php

namespace App\Services;

use App\Enums\AssetReceiptStatus;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\FunctionTestResult;
use App\Enums\TechnicianField;
use App\Models\Asset;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\Attachment;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates BAST asset receipts: draft creation, submission, technician function testing,
 * unit head confirmation, notifications, and initial maintenance scheduling (PRD FR-03.1–03.3).
 */
class AssetReceiptService
{
    public function __construct(
        private readonly NumberGenerator $numberGenerator,
        private readonly AssetService $assetService,
        private readonly AssetStatusService $statusService,
        private readonly MaintenanceScheduler $maintenanceScheduler,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, ?UploadedFile $bastFile = null): AssetReceipt
    {
        $receivedOn = Carbon::parse($data['received_on'], 'Asia/Jakarta');

        $receipt = DB::transaction(function () use ($data, $actor, $receivedOn, $bastFile): AssetReceipt {
            $number = $this->numberGenerator->generate('PNR', 'asset_receipts', 'number', $receivedOn);

            $receipt = AssetReceipt::query()->create([
                'number' => $number,
                'bast_number' => trim((string) $data['bast_number']),
                'received_on' => $receivedOn->toDateString(),
                'vendor_id' => (int) $data['vendor_id'],
                'funding_source_id' => (int) $data['funding_source_id'],
                'contract_number' => ! empty($data['contract_number']) ? trim((string) $data['contract_number']) : null,
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
                'status' => AssetReceiptStatus::DRAF,
                'created_by' => $actor->id,
            ]);

            $this->syncItems($receipt, $data, $actor);

            if ($bastFile !== null) {
                $this->storeAttachment($receipt, AttachmentCategory::BAST, $bastFile, $actor);
            }

            return $receipt->refresh();
        });

        return $receipt;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AssetReceipt $receipt, array $data, User $actor, ?UploadedFile $bastFile = null): AssetReceipt
    {
        if ($receipt->status !== AssetReceiptStatus::DRAF) {
            throw ValidationException::withMessages([
                'status' => 'Penerimaan yang sudah diajukan tidak dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($receipt, $data, $actor, $bastFile): AssetReceipt {
            $receipt->update([
                'bast_number' => trim((string) $data['bast_number']),
                'received_on' => $data['received_on'],
                'vendor_id' => (int) $data['vendor_id'],
                'funding_source_id' => (int) $data['funding_source_id'],
                'contract_number' => ! empty($data['contract_number']) ? trim((string) $data['contract_number']) : null,
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            $this->syncItems($receipt, $data, $actor);

            if ($bastFile !== null) {
                $this->storeAttachment($receipt, AttachmentCategory::BAST, $bastFile, $actor);
            }

            return $receipt->refresh();
        });
    }

    public function storeAttachment(
        AssetReceipt|AssetReceiptItem $target,
        AttachmentCategory $category,
        UploadedFile $file,
        User $actor,
    ): Attachment {
        $folder = $target instanceof AssetReceipt
            ? "receipts/{$target->id}"
            : "receipt-items/{$target->id}";

        $path = $file->store($folder, 'local');

        return Attachment::query()->create([
            'attachable_type' => $target->getMorphClass(),
            'attachable_id' => $target->id,
            'category' => $category,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'uploaded_by' => $actor->id,
        ]);
    }

    public function submit(AssetReceipt $receipt, User $actor): AssetReceipt
    {
        if ($receipt->status !== AssetReceiptStatus::DRAF) {
            throw ValidationException::withMessages([
                'status' => 'Hanya penerimaan berstatus Draf yang dapat diajukan.',
            ]);
        }

        $receipt->load('items.asset.subcategory.category', 'items.asset.unit');

        if ($receipt->items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Tambahkan minimal satu aset sebelum mengajukan penerimaan.',
            ]);
        }

        $needsFunctionTest = $receipt->items->contains('requires_function_test', true);
        $nextStatus = $needsFunctionTest
            ? AssetReceiptStatus::MENUNGGU_UJI_FUNGSI
            : AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT;

        DB::transaction(function () use ($receipt, $actor, $nextStatus): void {
            $receipt->update(['status' => $nextStatus]);

            activity('receipt')
                ->performedOn($receipt)
                ->causedBy($actor)
                ->withProperties(['status' => $nextStatus->value])
                ->log("Penerimaan {$receipt->number} diajukan ({$nextStatus->label()})");
        });

        if ($needsFunctionTest) {
            $this->notifyTechniciansForFunctionTest($receipt);
        } else {
            $this->notifyUnitHeadsForConfirmation($receipt);
        }

        return $receipt->refresh();
    }

    /**
     * @param  array{function_test_result: string, function_test_notes?: ?string}  $data
     */
    public function recordFunctionTest(
        AssetReceipt $receipt,
        AssetReceiptItem $item,
        array $data,
        User $technician,
        ?UploadedFile $attachment = null,
    ): AssetReceipt {
        if ($item->receipt_id !== $receipt->id) {
            abort(404);
        }

        if (! $item->requires_function_test) {
            throw ValidationException::withMessages([
                'function_test_result' => 'Item ini tidak memerlukan uji fungsi.',
            ]);
        }

        if ($item->isResolved()) {
            throw ValidationException::withMessages([
                'function_test_result' => 'Item yang sudah dikonfirmasi unit atau diretur tidak dapat diubah hasil uji fungsinya.',
            ]);
        }

        $result = FunctionTestResult::from($data['function_test_result']);
        $notes = isset($data['function_test_notes']) ? trim((string) $data['function_test_notes']) : null;

        $notifyUnitConfirm = false;

        DB::transaction(function () use ($receipt, $item, $result, $notes, $technician, $attachment, &$notifyUnitConfirm): void {
            $item->update([
                'function_test_result' => $result,
                'function_test_notes' => $notes !== '' ? $notes : null,
                'tested_by' => $technician->id,
                'tested_at' => now(),
            ]);

            if ($attachment !== null) {
                $this->storeAttachment($item, AttachmentCategory::SERTIFIKAT, $attachment, $technician);
            }

            activity('receipt')
                ->performedOn($receipt)
                ->causedBy($technician)
                ->withProperties([
                    'asset_id' => $item->asset_id,
                    'inventory_code' => $item->asset?->inventory_code,
                    'result' => $result->value,
                    'notes' => $notes,
                ])
                ->log("Uji fungsi {$item->asset?->inventory_code}: {$result->label()}");

            $receipt->load('items.asset.unit');

            $allTested = $receipt->items
                ->where('requires_function_test', true)
                ->every(fn (AssetReceiptItem $i): bool => $i->function_test_result !== null);

            $hasConfirmable = $receipt->items->contains(fn (AssetReceiptItem $i): bool => $i->canBeConfirmed());

            if ($allTested && $hasConfirmable && $receipt->status === AssetReceiptStatus::MENUNGGU_UJI_FUNGSI) {
                $receipt->update(['status' => AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT]);
                $notifyUnitConfirm = true;
            }
        });

        if ($result === FunctionTestResult::TIDAK_LULUS) {
            NotificationDispatcher::send(
                NotificationDispatcher::usersWithRole('ADMIN_ASET'),
                'receipt.function_test_failed',
                [
                    'title' => "Uji Fungsi Tidak Lulus ({$receipt->number})",
                    'body' => "Aset {$item->asset?->inventory_code} ({$item->asset?->name}) tidak lulus uji fungsi dan tetap berstatus Draf.",
                    'url' => route('receipts.show', $receipt),
                    'icon' => 'AlertTriangle',
                    'variant' => 'danger',
                ],
            );
        }

        if ($notifyUnitConfirm) {
            $this->notifyUnitHeadsForConfirmation($receipt);
        }

        return $receipt->refresh();
    }

    public function confirmItem(AssetReceipt $receipt, AssetReceiptItem $item, User $pjUnit): AssetReceipt
    {
        if ($item->receipt_id !== $receipt->id) {
            abort(404);
        }

        if ($item->isResolved()) {
            throw ValidationException::withMessages([
                'item' => 'Item penerimaan ini sudah dikonfirmasi atau diretur.',
            ]);
        }

        if (! $item->canBeConfirmed()) {
            throw ValidationException::withMessages([
                'item' => 'Item ini belum lulus uji fungsi dan tidak dapat dikonfirmasi.',
            ]);
        }

        $item->load('asset.subcategory');

        DB::transaction(function () use ($receipt, $item, $pjUnit): void {
            $now = now('Asia/Jakarta');

            $item->update([
                'confirmed_by' => $pjUnit->id,
                'confirmed_at' => $now,
            ]);

            $this->statusService->transition(
                $item->asset,
                AssetStatus::SIAP_PAKAI,
                $pjUnit,
                "Konfirmasi penerimaan unit pada {$receipt->number}",
                $item,
            );

            $this->maintenanceScheduler->createInitialSchedules($item->asset, $now);

            $this->completeIfResolved($receipt, $pjUnit);
        });

        return $receipt->refresh();
    }

    /**
     * Return an item that failed its function test to the vendor (review 03-03).
     * The draft asset is cancelled (never becomes SIAP_PAKAI) so the receipt can still be completed.
     */
    public function returnItem(AssetReceipt $receipt, AssetReceiptItem $item, User $actor, string $reason): AssetReceipt
    {
        if ($item->receipt_id !== $receipt->id) {
            abort(404);
        }

        if (! $item->canBeReturned()) {
            throw ValidationException::withMessages([
                'item' => 'Hanya item yang tidak lulus uji fungsi dan belum diselesaikan yang dapat diretur ke vendor.',
            ]);
        }

        $trimmed = trim($reason);
        $item->load('asset');
        $notifyUnitConfirm = false;

        DB::transaction(function () use ($receipt, $item, $actor, $trimmed, &$notifyUnitConfirm): void {
            $item->update([
                'returned_by' => $actor->id,
                'returned_at' => now(),
                'return_reason' => $trimmed,
            ]);

            $this->assetService->cancelDraft(
                $item->asset,
                $actor,
                "Diretur ke vendor ({$receipt->number}): {$trimmed}",
            );

            activity('receipt')
                ->performedOn($receipt)
                ->causedBy($actor)
                ->withProperties([
                    'asset_id' => $item->asset_id,
                    'inventory_code' => $item->asset?->inventory_code,
                    'reason' => $trimmed,
                ])
                ->log("Item {$item->asset?->inventory_code} diretur ke vendor");

            if ($this->completeIfResolved($receipt, $actor)) {
                return;
            }

            $receipt->load('items');

            $allTested = $receipt->items
                ->where('requires_function_test', true)
                ->every(fn (AssetReceiptItem $i): bool => $i->function_test_result !== null);

            $hasConfirmable = $receipt->items->contains(fn (AssetReceiptItem $i): bool => $i->canBeConfirmed());

            if ($allTested && $hasConfirmable && $receipt->status === AssetReceiptStatus::MENUNGGU_UJI_FUNGSI) {
                $receipt->update(['status' => AssetReceiptStatus::MENUNGGU_KONFIRMASI_UNIT]);
                $notifyUnitConfirm = true;
            }
        });

        if ($notifyUnitConfirm) {
            $receipt->load('items.asset.unit');
            $this->notifyUnitHeadsForConfirmation($receipt);
        }

        return $receipt->refresh();
    }

    /**
     * Mark the receipt SELESAI once every item is confirmed or returned.
     */
    private function completeIfResolved(AssetReceipt $receipt, User $actor): bool
    {
        $receipt->refresh()->load('items');

        if (! $receipt->items->every(fn (AssetReceiptItem $i): bool => $i->isResolved())) {
            return false;
        }

        $receipt->update(['status' => AssetReceiptStatus::SELESAI]);

        activity('receipt')
            ->performedOn($receipt)
            ->causedBy($actor)
            ->log("Penerimaan {$receipt->number} selesai seluruhnya");

        return true;
    }

    /**
     * Sync receipt items using existing draft asset IDs and/or inline new asset definitions.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncItems(AssetReceipt $receipt, array $data, User $actor): void
    {
        $existingIds = collect($data['existing_asset_ids'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        $createdIds = collect();

        foreach ($data['new_assets'] ?? [] as $newAssetData) {
            $assetPayload = array_merge($newAssetData, [
                'vendor_id' => $newAssetData['vendor_id'] ?? $receipt->vendor_id,
                'funding_source_id' => $newAssetData['funding_source_id'] ?? $receipt->funding_source_id,
                'contract_number' => $newAssetData['contract_number'] ?? $receipt->contract_number,
                'acquisition_date' => $newAssetData['acquisition_date'] ?? $receipt->received_on->format('Y-m-d'),
            ]);

            $created = $this->assetService->create($assetPayload, $actor);
            $createdIds->push($created->id);
        }

        $allAssetIds = $existingIds->merge($createdIds)->unique()->values();

        // Remove items unselected during draft editing
        $receipt->items()
            ->whereNotIn('asset_id', $allAssetIds->all())
            ->delete();

        $assets = Asset::query()
            ->with('subcategory.category')
            ->whereIn('id', $allAssetIds->all())
            ->get()
            ->keyBy('id');

        foreach ($allAssetIds as $assetId) {
            /** @var Asset|null $asset */
            $asset = $assets->get($assetId);
            if ($asset === null) {
                continue;
            }

            AssetReceiptItem::query()->updateOrCreate(
                [
                    'receipt_id' => $receipt->id,
                    'asset_id' => $asset->id,
                ],
                [
                    'requires_function_test' => $asset->requiresFunctionTest(),
                ],
            );
        }
    }

    private function notifyTechniciansForFunctionTest(AssetReceipt $receipt): void
    {
        $fields = $receipt->items
            ->filter(fn (AssetReceiptItem $item): bool => $item->requires_function_test)
            ->map(fn (AssetReceiptItem $item): TechnicianField => $item->asset?->subcategory?->technician_field ?? TechnicianField::ELEKTROMEDIS)
            ->unique(fn (TechnicianField $f): string => $f->value);

        foreach ($fields as $field) {
            NotificationDispatcher::send(
                NotificationDispatcher::techniciansOf($field),
                'receipt.function_test_requested',
                [
                    'title' => "Menunggu Uji Fungsi ({$receipt->number})",
                    'body' => "Penerimaan BAST {$receipt->bast_number} memerlukan uji fungsi alat medis.",
                    'url' => route('receipts.show', $receipt),
                    'icon' => 'ClipboardCheck',
                    'variant' => 'info',
                ],
            );
        }
    }

    private function notifyUnitHeadsForConfirmation(AssetReceipt $receipt): void
    {
        $unitIds = $receipt->items
            ->filter(fn (AssetReceiptItem $item): bool => $item->canBeConfirmed())
            ->map(fn (AssetReceiptItem $item): ?int => $item->asset?->unit_id)
            ->filter()
            ->unique();

        foreach ($unitIds as $unitId) {
            $unit = Unit::query()->find($unitId);
            if ($unit === null) {
                continue;
            }

            NotificationDispatcher::send(
                NotificationDispatcher::unitHeads($unit),
                'receipt.confirmation_requested',
                [
                    'title' => "Konfirmasi Penerimaan Aset ({$receipt->number})",
                    'body' => "Aset baru untuk unit {$unit->name} siap dikonfirmasi penempatannya.",
                    'url' => route('receipts.show', $receipt),
                    'icon' => 'PackageCheck',
                    'variant' => 'info',
                ],
            );
        }
    }
}
