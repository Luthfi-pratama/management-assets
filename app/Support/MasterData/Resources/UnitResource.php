<?php

namespace App\Support\MasterData\Resources;

use App\Models\Unit;
use App\Models\User;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<Unit> */
class UnitResource extends MasterResource
{
    public function key(): string
    {
        return 'units';
    }

    public function label(): string
    {
        return 'Unit Kerja';
    }

    public function singularLabel(): string
    {
        return 'Unit Kerja';
    }

    public function model(): string
    {
        return Unit::class;
    }

    public function fields(): array
    {
        $heads = User::role('PENANGGUNG_JAWAB_UNIT')->where('is_active', true)->orderBy('name')->get();

        return [
            ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'placeholder' => 'ICU'],
            ['name' => 'name', 'label' => 'Nama unit', 'type' => 'text', 'required' => true],
            ['name' => 'head_user_id', 'label' => 'Kepala unit', 'type' => 'select', 'options' => $this->optionsFrom($heads),
                'help' => 'Hanya pengguna dengan role Penanggung Jawab Unit.'],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Unit'],
            ['key' => 'head', 'label' => 'Kepala unit'],
            ['key' => 'rooms', 'label' => 'Jumlah ruangan'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('units')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'head_user_id' => ['nullable', Rule::exists('users', 'id'), function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value && ! User::find($value)?->hasRole('PENANGGUNG_JAWAB_UNIT')) {
                    $fail('Kepala unit harus pengguna dengan role Penanggung Jawab Unit.');
                }
            }],
            'is_active' => ['boolean'],
        ];
    }

    public function searchColumns(): array
    {
        return ['code', 'name'];
    }

    public function with(): array
    {
        return ['head'];
    }

    public function query(): Builder
    {
        return parent::query()->withCount('rooms');
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'code' => $record->code,
            'head' => $record->head?->name,
            'rooms' => $record->rooms_count,
        ];
    }
}
