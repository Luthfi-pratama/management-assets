<?php

namespace App\Support\MasterData\Resources;

use App\Models\AssetCategory;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * The three top-level categories (Medis, Non-Medis, Fasilitas) are fixed by the PRD:
 * they can be renamed but not created or switched off.
 *
 * @extends MasterResource<AssetCategory>
 */
class AssetCategoryResource extends MasterResource
{
    public function key(): string
    {
        return 'categories';
    }

    public function label(): string
    {
        return 'Kategori';
    }

    public function singularLabel(): string
    {
        return 'Kategori Aset';
    }

    public function model(): string
    {
        return AssetCategory::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama kategori', 'type' => 'text', 'required' => true],
            ['name' => 'inventory_prefix', 'label' => 'Prefix kode inventaris', 'type' => 'text', 'required' => true,
                'help' => '2–5 huruf kapital, dipakai pada format kode inventaris ({CAT}).'],
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Kategori'],
            ['key' => 'inventory_prefix', 'label' => 'Prefix'],
            ['key' => 'subcategories', 'label' => 'Sub-kategori'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'inventory_prefix' => ['required', 'string', 'regex:/^[A-Z]{2,5}$/', Rule::unique('asset_categories')->ignore($record)],
        ];
    }

    public function hasActiveFlag(): bool
    {
        return false;
    }

    public function canCreate(): bool
    {
        return false;
    }

    public function orderColumn(): string
    {
        return 'id';
    }

    public function query(): Builder
    {
        return parent::query()->withCount('subcategories');
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'code' => $record->code,
            'inventory_prefix' => $record->inventory_prefix,
            'subcategories' => $record->subcategories_count,
        ];
    }
}
