<?php

namespace App\Http\Requests\Receipts;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class ReceiptFormRequest extends FormRequest
{
    abstract protected function editingReceipt(): ?AssetReceipt;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $today = now('Asia/Jakarta')->toDateString();

        return [
            'bast_number' => ['required', 'string', 'max:100'],
            'received_on' => ['required', 'date', "before_or_equal:{$today}"],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'funding_source_id' => ['required', 'integer', 'exists:funding_sources,id'],
            'contract_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'bast_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],

            'existing_asset_ids' => ['nullable', 'array'],
            'existing_asset_ids.*' => ['integer', 'exists:assets,id'],

            'new_assets' => ['nullable', 'array'],
            'new_assets.*.inventory_code' => ['nullable', 'string', 'max:64', 'distinct'],
            'new_assets.*.name' => ['required', 'string', 'max:255'],
            'new_assets.*.subcategory_id' => ['required', 'integer', 'exists:asset_subcategories,id'],
            'new_assets.*.bmd_code_id' => ['required', 'integer', 'exists:bmd_codes,id'],
            'new_assets.*.brand_id' => ['required', 'integer', 'exists:brands,id'],
            'new_assets.*.model' => ['required', 'string', 'max:255'],
            'new_assets.*.serial_number' => ['required', 'string', 'max:255'],
            'new_assets.*.room_id' => ['required', 'integer', 'exists:rooms,id'],
            'new_assets.*.unit_id' => ['required', 'integer', 'exists:units,id'],
            'new_assets.*.acquisition_value' => ['required', 'numeric', 'min:0'],
            'new_assets.*.permit_number' => ['nullable', 'string', 'max:100'],
            'new_assets.*.risk_class' => ['nullable', 'string', 'max:50'],
            'new_assets.*.requires_calibration' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $existingIds = collect($this->input('existing_asset_ids', []))
                    ->map(fn ($id): int => (int) $id)
                    ->filter(fn (int $id): bool => $id > 0)
                    ->unique()
                    ->values()
                    ->all();

                $newAssets = (array) $this->input('new_assets', []);

                if ($existingIds === [] && $newAssets === []) {
                    $validator->errors()->add('items', 'Tambahkan minimal satu aset ke dalam dokumen penerimaan.');

                    return;
                }

                $receipt = $this->editingReceipt();

                if ($existingIds !== []) {
                    $assets = Asset::query()->whereIn('id', $existingIds)->get()->keyBy('id');

                    $alreadyInOtherReceipt = AssetReceiptItem::query()
                        ->whereIn('asset_id', $existingIds)
                        ->when($receipt !== null, fn ($q) => $q->where('receipt_id', '!=', $receipt->id))
                        ->pluck('asset_id')
                        ->all();

                    foreach ($existingIds as $assetId) {
                        $asset = $assets->get($assetId);
                        if ($asset === null || $asset->isCancelled() || $asset->status !== AssetStatus::TERDAFTAR_DRAFT) {
                            $validator->errors()->add(
                                'existing_asset_ids',
                                'Hanya aset berstatus Draf aktif yang dapat dimasukkan ke penerimaan.'
                            );
                            break;
                        }

                        if (in_array($assetId, $alreadyInOtherReceipt, true)) {
                            $validator->errors()->add(
                                'existing_asset_ids',
                                "Aset {$asset->inventory_code} sudah terdaftar pada dokumen penerimaan lain."
                            );
                            break;
                        }
                    }
                }

                $seenBrandSerials = [];

                foreach ($newAssets as $index => $row) {
                    if (! empty($row['room_id']) && ! empty($row['unit_id'])) {
                        $room = Room::query()->find((int) $row['room_id']);
                        if ($room !== null && $room->unit_id !== (int) $row['unit_id']) {
                            $validator->errors()->add(
                                "new_assets.{$index}.unit_id",
                                'Ruangan yang dipilih tidak berada di bawah unit penanggung jawab tersebut.'
                            );
                        }
                    }

                    if (! empty($row['inventory_code'])) {
                        $code = trim((string) $row['inventory_code']);
                        if (Asset::query()->where('inventory_code', $code)->exists()) {
                            $validator->errors()->add(
                                "new_assets.{$index}.inventory_code",
                                'Kode inventaris sudah digunakan aset lain.'
                            );
                        }
                    }

                    if (! empty($row['brand_id']) && ! empty($row['serial_number'])) {
                        $brandId = (int) $row['brand_id'];
                        $serial = trim((string) $row['serial_number']);
                        $pairKey = $brandId.'|'.mb_strtolower($serial);

                        if (isset($seenBrandSerials[$pairKey]) || Asset::query()->where('brand_id', $brandId)->where('serial_number', $serial)->exists()) {
                            $validator->errors()->add(
                                "new_assets.{$index}.serial_number",
                                'Nomor seri sudah terdaftar untuk merek ini.'
                            );
                        }

                        $seenBrandSerials[$pairKey] = true;
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'received_on.before_or_equal' => 'Tanggal diterima tidak boleh melebihi hari ini.',
            'bast_file.mimes' => 'Dokumen BAST harus berformat PDF, JPG, atau PNG.',
            'bast_file.max' => 'Ukuran dokumen BAST maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bast_number' => 'Nomor BAST',
            'received_on' => 'Tanggal diterima',
            'vendor_id' => 'Vendor',
            'funding_source_id' => 'Sumber dana',
            'contract_number' => 'Nomor kontrak',
            'notes' => 'Catatan',
            'bast_file' => 'Dokumen BAST',
            'existing_asset_ids' => 'Aset draf terpilih',
            'new_assets.*.inventory_code' => 'Kode inventaris',
            'new_assets.*.name' => 'Nama aset',
            'new_assets.*.subcategory_id' => 'Sub-kategori',
            'new_assets.*.bmd_code_id' => 'Kode barang BMD',
            'new_assets.*.brand_id' => 'Merek',
            'new_assets.*.model' => 'Tipe/model',
            'new_assets.*.serial_number' => 'Nomor seri',
            'new_assets.*.room_id' => 'Ruangan',
            'new_assets.*.unit_id' => 'Unit penanggung jawab',
            'new_assets.*.acquisition_value' => 'Nilai perolehan',
        ];
    }
}
