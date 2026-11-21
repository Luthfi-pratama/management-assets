<?php

namespace App\Support\MasterData\Resources;

use App\Models\BmdCode;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<BmdCode> */
class BmdCodeResource extends MasterResource
{
    public function key(): string
    {
        return 'bmd-codes';
    }

    public function label(): string
    {
        return 'Kode Barang BMD';
    }

    public function singularLabel(): string
    {
        return 'Kode Barang BMD';
    }

    public function model(): string
    {
        return BmdCode::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode barang', 'type' => 'text', 'required' => true, 'placeholder' => '1.3.2.08.01.01.001'],
            ['name' => 'name', 'label' => 'Uraian', 'type' => 'text', 'required' => true],
            ['name' => 'default_useful_life_months', 'label' => 'Umur ekonomis (bulan)', 'type' => 'number',
                'help' => 'Bila diisi, menjadi default saat pencatatan aset.'],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Uraian'],
            ['key' => 'useful_life', 'label' => 'Umur ekonomis'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[0-9.]+$/', Rule::unique('bmd_codes')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'default_useful_life_months' => ['nullable', 'integer', 'between:1,600'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Kode barang hanya boleh berisi angka dan titik.'];
    }

    public function searchColumns(): array
    {
        return ['code', 'name'];
    }

    public function orderColumn(): string
    {
        return 'code';
    }

    public function display(Model $record): array
    {
        return [
            'name' => $record->name,
            'code' => $record->code,
            'useful_life' => $record->default_useful_life_months ? "{$record->default_useful_life_months} bulan" : null,
        ];
    }
}
