<?php

namespace App\Support\MasterData\Resources;

use App\Models\Building;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<Building> */
class BuildingResource extends MasterResource
{
    public function key(): string
    {
        return 'buildings';
    }

    public function label(): string
    {
        return 'Gedung';
    }

    public function singularLabel(): string
    {
        return 'Gedung';
    }

    public function model(): string
    {
        return Building::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'placeholder' => 'GU'],
            ['name' => 'name', 'label' => 'Nama gedung', 'type' => 'text', 'required' => true],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Gedung'],
            ['key' => 'floors', 'label' => 'Jumlah lantai'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('buildings')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    public function searchColumns(): array
    {
        return ['code', 'name'];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('floors');
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'code' => $record->code,
            'floors' => $record->floors_count,
        ];
    }
}
