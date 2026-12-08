<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Models\Asset;
use App\Models\AssetLocationHistory;
use App\Models\AssetSubcategory;
use App\Models\Attachment;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Settings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Orchestrates asset creation, editing, draft cancellation, and attachments.
 * Status transitions are always delegated to {@see AssetStatusService}.
 */
class AssetService
{
    private const MAX_CODE_ATTEMPTS = 3;

    public function __construct(
        private readonly AssetStatusService $statusService,
        private readonly InventoryCodeGenerator $codeGenerator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, ?UploadedFile $photo = null): Asset
    {
        $subcategory = AssetSubcategory::with('category')->findOrFail($data['subcategory_id']);
        $manualCode = ! empty($data['inventory_code']) ? trim((string) $data['inventory_code']) : null;
        $photoPath = $photo ? $photo->store('assets/photos', 'local') : null;

        // A generated code can collide with a concurrent save between generation and insert;
        // the unique index catches it and we retry with a fresh code.
        for ($attempt = 1; ; $attempt++) {
            $inventoryCode = $manualCode ?? $this->codeGenerator->generate($subcategory->category);

            try {
                return $this->insertAsset($data, $actor, $subcategory, $inventoryCode, $photoPath);
            } catch (UniqueConstraintViolationException $e) {
                $codeClash = str_contains($e->getMessage(), 'inventory_code');

                if (! $codeClash || $manualCode !== null || $attempt >= self::MAX_CODE_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function insertAsset(array $data, User $actor, AssetSubcategory $subcategory, string $inventoryCode, ?string $photoPath): Asset
    {
        return DB::transaction(function () use ($data, $actor, $subcategory, $inventoryCode, $photoPath): Asset {
            $acquisitionValue = (float) $data['acquisition_value'];
            $threshold = (float) Settings::get('asset.capitalization_threshold');

            $asset = Asset::query()->create([
                'inventory_code' => $inventoryCode,
                'name' => trim((string) $data['name']),
                'subcategory_id' => $subcategory->id,
                'bmd_code_id' => (int) $data['bmd_code_id'],
                'brand_id' => (int) $data['brand_id'],
                'model' => trim((string) $data['model']),
                'serial_number' => trim((string) $data['serial_number']),
                'room_id' => (int) $data['room_id'],
                'unit_id' => (int) $data['unit_id'],
                'acquisition_date' => $data['acquisition_date'],
                'acquisition_value' => $acquisitionValue,
                'residual_value' => (float) ($data['residual_value'] ?? 0),
                'useful_life_months' => (int) ($data['useful_life_months'] ?? $subcategory->default_useful_life_months),
                'funding_source_id' => (int) $data['funding_source_id'],
                'contract_number' => $data['contract_number'] ?? null,
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'warranty_starts_on' => $data['warranty_starts_on'] ?? null,
                'warranty_ends_on' => $data['warranty_ends_on'] ?? null,
                'permit_number' => $data['permit_number'] ?? null,
                'risk_class' => $data['risk_class'] ?? null,
                'requires_calibration' => array_key_exists('requires_calibration', $data) && $data['requires_calibration'] !== null
                    ? (bool) $data['requires_calibration']
                    : (bool) $subcategory->requires_calibration,
                'manufacture_year' => ! empty($data['manufacture_year']) ? (int) $data['manufacture_year'] : null,
                'parent_asset_id' => ! empty($data['parent_asset_id']) ? (int) $data['parent_asset_id'] : null,
                'condition' => AssetCondition::BAIK,
                'is_extracomptable' => $acquisitionValue < $threshold,
                'photo_path' => $photoPath,
                'created_by' => $actor->id,
            ]);

            $this->statusService->initializeDraft($asset, $actor);

            AssetLocationHistory::query()->create([
                'asset_id' => $asset->id,
                'room_id' => $asset->room_id,
                'unit_id' => $asset->unit_id,
                'started_at' => now(),
                'source_type' => $asset->getMorphClass(),
                'source_id' => $asset->id,
            ]);

            return $asset->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Asset $asset, array $data, User $actor, ?UploadedFile $photo = null): Asset
    {
        $subcategory = AssetSubcategory::query()->findOrFail($data['subcategory_id']);
        $oldPhotoPath = $asset->photo_path;
        $newPhotoPath = $photo ? $photo->store("assets/{$asset->id}/photos", 'local') : $oldPhotoPath;

        $updated = DB::transaction(function () use ($asset, $data, $subcategory, $newPhotoPath): Asset {
            $acquisitionValue = (float) $data['acquisition_value'];
            $threshold = (float) Settings::get('asset.capitalization_threshold');

            $roomChanged = $asset->room_id !== (int) $data['room_id'] || $asset->unit_id !== (int) $data['unit_id'];

            $asset->update([
                'inventory_code' => trim((string) $data['inventory_code']),
                'name' => trim((string) $data['name']),
                'subcategory_id' => $subcategory->id,
                'bmd_code_id' => (int) $data['bmd_code_id'],
                'brand_id' => (int) $data['brand_id'],
                'model' => trim((string) $data['model']),
                'serial_number' => trim((string) $data['serial_number']),
                'room_id' => (int) $data['room_id'],
                'unit_id' => (int) $data['unit_id'],
                'acquisition_date' => $data['acquisition_date'],
                'acquisition_value' => $acquisitionValue,
                'residual_value' => (float) ($data['residual_value'] ?? 0),
                'useful_life_months' => (int) ($data['useful_life_months'] ?? $subcategory->default_useful_life_months),
                'funding_source_id' => (int) $data['funding_source_id'],
                'contract_number' => $data['contract_number'] ?? null,
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'warranty_starts_on' => $data['warranty_starts_on'] ?? null,
                'warranty_ends_on' => $data['warranty_ends_on'] ?? null,
                'permit_number' => $data['permit_number'] ?? null,
                'risk_class' => $data['risk_class'] ?? null,
                'requires_calibration' => array_key_exists('requires_calibration', $data) && $data['requires_calibration'] !== null
                    ? (bool) $data['requires_calibration']
                    : (bool) $subcategory->requires_calibration,
                'manufacture_year' => ! empty($data['manufacture_year']) ? (int) $data['manufacture_year'] : null,
                'parent_asset_id' => ! empty($data['parent_asset_id']) ? (int) $data['parent_asset_id'] : null,
                'is_extracomptable' => $acquisitionValue < $threshold,
                'photo_path' => $newPhotoPath,
            ]);

            if ($roomChanged) {
                $now = now();
                AssetLocationHistory::query()
                    ->where('asset_id', $asset->id)
                    ->whereNull('ended_at')
                    ->update(['ended_at' => $now]);

                AssetLocationHistory::query()->create([
                    'asset_id' => $asset->id,
                    'room_id' => $asset->room_id,
                    'unit_id' => $asset->unit_id,
                    'started_at' => $now,
                    'source_type' => $asset->getMorphClass(),
                    'source_id' => $asset->id,
                ]);
            }

            return $asset->refresh();
        });

        if ($photo && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

        return $updated;
    }

    public function cancelDraft(Asset $asset, User $actor, string $reason): Asset
    {
        $trimmed = trim($reason);

        DB::transaction(function () use ($asset, $actor, $trimmed): void {
            $asset->update([
                'cancelled_at' => now(),
                'cancelled_reason' => $trimmed,
            ]);

            activity('asset')
                ->performedOn($asset)
                ->causedBy($actor)
                ->withProperties(['reason' => $trimmed])
                ->log('Draf aset dibatalkan');
        });

        return $asset->refresh();
    }

    public function storeAttachment(Asset $asset, AttachmentCategory $category, UploadedFile $file, User $actor): Attachment
    {
        $path = $file->store("assets/{$asset->id}/attachments", 'local');

        return Attachment::query()->create([
            'attachable_type' => $asset->getMorphClass(),
            'attachable_id' => $asset->id,
            'category' => $category,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'uploaded_by' => $actor->id,
        ]);
    }

    /**
     * Shared active master-data dropdown options for asset creation/editing and receipt inline items.
     *
     * @return array<string, mixed>
     */
    public function masterFormOptions(?int $excludeAssetId = null): array
    {
        return [
            'subcategories' => AssetSubcategory::query()
                ->with('category')
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (AssetSubcategory $sub): array => [
                    'value' => (string) $sub->id,
                    'label' => "{$sub->name} ({$sub->category->name})",
                    'category_name' => $sub->category->name,
                    'category_code' => $sub->category->code,
                    'default_useful_life_months' => $sub->default_useful_life_months,
                    'requires_calibration' => $sub->requires_calibration,
                ])
                ->all(),
            'bmdCodes' => BmdCode::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get()
                ->map(fn (BmdCode $b): array => [
                    'value' => (string) $b->id,
                    'label' => "{$b->code} — {$b->name}",
                ])
                ->all(),
            'brands' => Brand::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Brand $b): array => [
                    'value' => (string) $b->id,
                    'label' => $b->name,
                ])
                ->all(),
            'rooms' => Room::query()
                ->with(['unit', 'floor.building'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Room $r): array => [
                    'value' => (string) $r->id,
                    'label' => "{$r->name} ({$r->unit->code})",
                    'unit_id' => (string) $r->unit_id,
                    'unit_name' => $r->unit->name,
                ])
                ->all(),
            'units' => Unit::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Unit $u): array => [
                    'value' => (string) $u->id,
                    'label' => $u->name,
                ])
                ->all(),
            'fundingSources' => FundingSource::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (FundingSource $f): array => [
                    'value' => (string) $f->id,
                    'label' => "{$f->code} — {$f->name}",
                ])
                ->all(),
            'vendors' => Vendor::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Vendor $v): array => [
                    'value' => (string) $v->id,
                    'label' => $v->name,
                ])
                ->all(),
            'parentAssets' => Asset::query()
                ->whereNull('cancelled_at')
                ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
                ->when($excludeAssetId, fn ($q) => $q->whereKeyNot($excludeAssetId))
                ->orderBy('inventory_code')
                ->limit(200)
                ->get(['id', 'inventory_code', 'name'])
                ->map(fn (Asset $a): array => [
                    'value' => (string) $a->id,
                    'label' => "{$a->inventory_code} — {$a->name}",
                ])
                ->all(),
            'capitalizationThreshold' => (int) Settings::get('asset.capitalization_threshold'),
            'codeFormat' => (string) Settings::get('asset.inventory_code_format'),
        ];
    }
}
