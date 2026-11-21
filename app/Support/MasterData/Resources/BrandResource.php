<?php

namespace App\Support\MasterData\Resources;

use App\Models\Brand;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<Brand> */
class BrandResource extends MasterResource
{
    public function key(): string
    {
        return 'brands';
    }

    public function label(): string
    {
        return 'Merek';
    }

    public function singularLabel(): string
    {
        return 'Merek';
    }

    public function model(): string
    {
        return Brand::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama merek', 'type' => 'text', 'required' => true],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Merek']];
    }

    public function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('brands')->ignore($record)],
            'is_active' => ['boolean'],
        ];
    }

    public function display(Model $record): array
    {
        return ['name' => $record->name];
    }
}
