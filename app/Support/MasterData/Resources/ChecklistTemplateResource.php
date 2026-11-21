<?php

namespace App\Support\MasterData\Resources;

use App\Models\AssetSubcategory;
use App\Models\PmChecklistTemplate;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<PmChecklistTemplate> */
class ChecklistTemplateResource extends MasterResource
{
    public function key(): string
    {
        return 'checklist-templates';
    }

    public function label(): string
    {
        return 'Template Checklist PM';
    }

    public function singularLabel(): string
    {
        return 'Template Checklist PM';
    }

    public function model(): string
    {
        return PmChecklistTemplate::class;
    }

    public function fields(): array
    {
        $subcategories = AssetSubcategory::query()->where('is_active', true)->whereNotNull('pm_interval_months')->orderBy('name')->get();

        return [
            ['name' => 'subcategory_id', 'label' => 'Sub-kategori', 'type' => 'select', 'required' => true, 'options' => $this->optionsFrom($subcategories)],
            ['name' => 'name', 'label' => 'Nama template', 'type' => 'text', 'required' => true],
            ['name' => 'items', 'label' => 'Butir pemeriksaan', 'type' => 'checklist', 'required' => true],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Template'],
            ['key' => 'subcategory', 'label' => 'Sub-kategori'],
            ['key' => 'items', 'label' => 'Jumlah butir'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'subcategory_id' => ['required', Rule::exists('asset_subcategories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.label' => ['required', 'string', 'max:150'],
            'items.*.type' => ['required', Rule::in(['check', 'text', 'number'])],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu butir pemeriksaan.',
            'items.*.label.required' => 'Setiap butir pemeriksaan wajib memiliki nama.',
        ];
    }

    public function with(): array
    {
        return ['subcategory'];
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'subcategory' => $record->subcategory?->name,
            'items' => count($record->items ?? []),
        ];
    }
}
