<?php

namespace App\Http\Requests\Assets;

use App\Models\Asset;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class AssetFormRequest extends FormRequest
{
    abstract protected function editingAsset(): ?Asset;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $asset = $this->editingAsset();
        $today = now('Asia/Jakarta')->toDateString();
        $currentYear = (int) now('Asia/Jakarta')->format('Y');

        return [
            'inventory_code' => [
                $asset ? 'required' : 'nullable',
                'string',
                'max:64',
                Rule::unique('assets', 'inventory_code')->ignore($asset?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'subcategory_id' => ['required', 'integer', 'exists:asset_subcategories,id'],
            'bmd_code_id' => ['required', 'integer', 'exists:bmd_codes,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'model' => ['required', 'string', 'max:255'],
            'serial_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('assets', 'serial_number')
                    ->where(fn ($query) => $query->where('brand_id', $this->input('brand_id')))
                    ->ignore($asset?->id),
            ],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'acquisition_date' => ['required', 'date', "before_or_equal:{$today}"],
            'acquisition_value' => ['required', 'numeric', 'min:0'],
            'residual_value' => ['nullable', 'numeric', 'min:0', 'lte:acquisition_value'],
            'useful_life_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'funding_source_id' => ['required', 'integer', 'exists:funding_sources,id'],
            'contract_number' => ['nullable', 'string', 'max:100'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'warranty_starts_on' => ['nullable', 'date'],
            'warranty_ends_on' => [
                'nullable',
                'date',
                Rule::when(
                    filled($this->input('warranty_starts_on')),
                    ['after_or_equal:warranty_starts_on'],
                ),
            ],
            'permit_number' => ['nullable', 'string', 'max:100'],
            'risk_class' => ['nullable', 'string', 'max:50'],
            'requires_calibration' => ['nullable', 'boolean'],
            'manufacture_year' => ['nullable', 'integer', 'min:1950', "max:{$currentYear}"],
            'parent_asset_id' => array_filter([
                'nullable',
                'integer',
                'exists:assets,id',
                $asset ? Rule::notIn([$asset->id]) : null,
            ]),
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:10240'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->hasAny(['room_id', 'unit_id'])) {
                    $room = Room::query()->find($this->integer('room_id'));
                    if ($room !== null && $room->unit_id !== $this->integer('unit_id')) {
                        $validator->errors()->add(
                            'unit_id',
                            'Ruangan yang dipilih tidak berada di bawah unit penanggung jawab tersebut.'
                        );
                    }
                }

                $asset = $this->editingAsset();
                $parentId = $this->integer('parent_asset_id');
                if ($asset !== null && $parentId > 0 && $parentId !== $asset->id) {
                    $visited = [$asset->id];
                    $cursorId = $parentId;
                    while ($cursorId !== null) {
                        if (in_array($cursorId, $visited, true)) {
                            $validator->errors()->add('parent_asset_id', 'Aset induk tidak boleh membentuk relasi melingkar.');
                            break;
                        }
                        $visited[] = $cursorId;
                        $cursorId = Asset::query()->whereKey($cursorId)->value('parent_asset_id');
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
            'serial_number.unique' => 'Nomor seri sudah terdaftar untuk merek ini.',
            'inventory_code.unique' => 'Kode inventaris sudah digunakan aset lain.',
            'acquisition_date.before_or_equal' => 'Tanggal perolehan tidak boleh melebihi hari ini.',
            'warranty_ends_on.after_or_equal' => 'Tanggal akhir garansi harus sama atau setelah tanggal mulai garansi.',
            'residual_value.lte' => 'Nilai residu tidak boleh lebih besar dari nilai perolehan.',
            'parent_asset_id.not_in' => 'Aset induk tidak boleh merujuk pada dirinya sendiri.',
            'photo.mimes' => 'Foto aset harus berformat JPG atau PNG.',
            'photo.max' => 'Ukuran foto aset maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'inventory_code' => 'Kode inventaris',
            'name' => 'Nama aset',
            'subcategory_id' => 'Sub-kategori',
            'bmd_code_id' => 'Kode barang BMD',
            'brand_id' => 'Merek',
            'model' => 'Tipe/model',
            'serial_number' => 'Nomor seri',
            'room_id' => 'Ruangan',
            'unit_id' => 'Unit penanggung jawab',
            'acquisition_date' => 'Tanggal perolehan',
            'acquisition_value' => 'Nilai perolehan',
            'residual_value' => 'Nilai residu',
            'useful_life_months' => 'Umur ekonomis',
            'funding_source_id' => 'Sumber dana',
            'contract_number' => 'Nomor kontrak',
            'vendor_id' => 'Vendor',
            'warranty_starts_on' => 'Tanggal mulai garansi',
            'warranty_ends_on' => 'Tanggal akhir garansi',
            'permit_number' => 'Nomor izin edar',
            'risk_class' => 'Kelas risiko',
            'requires_calibration' => 'Wajib kalibrasi',
            'manufacture_year' => 'Tahun pembuatan',
            'parent_asset_id' => 'Aset induk',
            'photo' => 'Foto aset',
        ];
    }
}
