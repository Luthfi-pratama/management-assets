<?php

namespace App\Support\MasterData\Resources;

use App\Models\Building;
use App\Models\Floor;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<Floor> */
class FloorResource extends MasterResource
{
    public function key(): string
    {
        return 'floors';
    }

    public function label(): string
    {
        return 'Lantai';
    }

    public function singularLabel(): string
    {
        return 'Lantai';
    }

    public function model(): string
    {
        return Floor::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'building_id', 'label' => 'Gedung', 'type' => 'select', 'required' => true,
                'options' => $this->optionsFrom(Building::query()->where('is_active', true)->orderBy('name')->get())],
            ['name' => 'name', 'label' => 'Nama lantai', 'type' => 'text', 'required' => true, 'placeholder' => 'Lantai 1'],
            ['name' => 'level', 'label' => 'Tingkat (angka)', 'type' => 'number', 'required' => true, 'help' => 'Gunakan angka negatif untuk basement.'],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Lantai'],
            ['key' => 'building', 'label' => 'Gedung'],
            ['key' => 'rooms', 'label' => 'Jumlah ruangan'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'building_id' => ['required', Rule::exists('buildings', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'integer', 'between:-10,200',
                Rule::unique('floors')->where('building_id', request()->integer('building_id'))->ignore($record)],
            'is_active' => ['boolean'],
        ];
    }

    public function with(): array
    {
        return ['building'];
    }

    public function query(): Builder
    {
        return Floor::query()->with($this->with())->withCount('rooms')->orderBy('building_id')->orderBy('level');
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'building' => $record->building?->name,
            'rooms' => $record->rooms_count,
        ];
    }
}
