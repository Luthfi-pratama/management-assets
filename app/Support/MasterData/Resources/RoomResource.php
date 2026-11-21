<?php

namespace App\Support\MasterData\Resources;

use App\Models\Floor;
use App\Models\Room;
use App\Models\Unit;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<Room> */
class RoomResource extends MasterResource
{
    public function key(): string
    {
        return 'rooms';
    }

    public function label(): string
    {
        return 'Ruangan';
    }

    public function singularLabel(): string
    {
        return 'Ruangan';
    }

    public function model(): string
    {
        return Room::class;
    }

    public function fields(): array
    {
        $floors = Floor::query()->with('building')->where('is_active', true)->orderBy('building_id')->orderBy('level')->get()
            ->map(fn (Floor $floor) => ['value' => $floor->id, 'label' => "{$floor->building?->name} — {$floor->name}"])
            ->all();

        return [
            ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'placeholder' => 'ICU-01'],
            ['name' => 'name', 'label' => 'Nama ruangan', 'type' => 'text', 'required' => true],
            ['name' => 'floor_id', 'label' => 'Gedung & lantai', 'type' => 'select', 'required' => true, 'options' => $floors],
            ['name' => 'unit_id', 'label' => 'Unit penanggung jawab', 'type' => 'select', 'required' => true,
                'options' => $this->optionsFrom(Unit::query()->where('is_active', true)->orderBy('name')->get())],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Ruangan'],
            ['key' => 'location', 'label' => 'Lokasi'],
            ['key' => 'unit', 'label' => 'Unit'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('rooms')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'floor_id' => ['required', Rule::exists('floors', 'id')],
            'unit_id' => ['required', Rule::exists('units', 'id')],
            'is_active' => ['boolean'],
        ];
    }

    public function searchColumns(): array
    {
        return ['code', 'name'];
    }

    public function with(): array
    {
        return ['floor.building', 'unit'];
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'code' => $record->code,
            'location' => "{$record->floor?->building?->name} — {$record->floor?->name}",
            'unit' => $record->unit?->name,
        ];
    }
}
