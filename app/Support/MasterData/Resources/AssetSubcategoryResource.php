<?php

namespace App\Support\MasterData\Resources;

use App\Enums\TechnicianField;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<AssetSubcategory> */
class AssetSubcategoryResource extends MasterResource
{
    public function key(): string
    {
        return 'subcategories';
    }

    public function label(): string
    {
        return 'Sub-kategori';
    }

    public function singularLabel(): string
    {
        return 'Sub-kategori Aset';
    }

    public function model(): string
    {
        return AssetSubcategory::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'category_id', 'label' => 'Kategori', 'type' => 'select', 'required' => true,
                'options' => $this->optionsFrom(AssetCategory::query()->orderBy('id')->get())],
            ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'placeholder' => 'PATIENT-MONITOR'],
            ['name' => 'name', 'label' => 'Nama sub-kategori', 'type' => 'text', 'required' => true],
            ['name' => 'technician_field', 'label' => 'Bidang teknisi', 'type' => 'select', 'required' => true,
                'options' => $this->optionsFromEnum(TechnicianField::class), 'help' => 'Menentukan antrean teknisi untuk tiket kerusakan.'],
            ['name' => 'default_useful_life_months', 'label' => 'Umur ekonomis default (bulan)', 'type' => 'number', 'required' => true],
            ['name' => 'pm_interval_months', 'label' => 'Interval PM (bulan)', 'type' => 'number', 'help' => 'Kosongkan bila tidak ada PM rutin.'],
            ['name' => 'requires_calibration', 'label' => 'Wajib kalibrasi', 'type' => 'boolean'],
            ['name' => 'calibration_interval_months', 'label' => 'Interval kalibrasi (bulan)', 'type' => 'number', 'help' => 'Wajib diisi bila wajib kalibrasi.'],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Sub-kategori'],
            ['key' => 'category', 'label' => 'Kategori'],
            ['key' => 'technician_field', 'label' => 'Bidang teknisi'],
            ['key' => 'schedule', 'label' => 'PM / Kalibrasi'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'category_id' => ['required', Rule::exists('asset_categories', 'id')],
            'code' => ['required', 'string', 'max:30', Rule::unique('asset_subcategories')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'technician_field' => ['required', Rule::enum(TechnicianField::class)],
            'default_useful_life_months' => ['required', 'integer', 'between:1,600'],
            'pm_interval_months' => ['nullable', 'integer', 'between:1,120'],
            'requires_calibration' => ['boolean'],
            'calibration_interval_months' => ['nullable', 'required_if_accepted:requires_calibration', 'integer', 'between:1,120'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'calibration_interval_months.required_if_accepted' => 'Interval kalibrasi wajib diisi untuk sub-kategori yang wajib kalibrasi.',
        ];
    }

    public function prepare(array $validated): array
    {
        if (empty($validated['requires_calibration'])) {
            $validated['calibration_interval_months'] = null;
        }

        return $validated;
    }

    public function searchColumns(): array
    {
        return ['code', 'name'];
    }

    public function with(): array
    {
        return ['category'];
    }

    public function display(Model $record): array
    {
        $pm = $record->pm_interval_months ? "PM {$record->pm_interval_months} bln" : 'Tanpa PM';
        $calibration = $record->requires_calibration ? "Kalibrasi {$record->calibration_interval_months} bln" : 'Tanpa kalibrasi';

        return [
            'name' => $record->name,
            'code' => $record->code,
            'category' => $record->category?->name,
            'technician_field' => $record->technician_field?->label(),
            'schedule' => "{$pm} · {$calibration}",
        ];
    }
}
