<?php

namespace App\Support\MasterData\Resources;

use App\Models\FundingSource;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<FundingSource> */
class FundingSourceResource extends MasterResource
{
    public function key(): string
    {
        return 'funding-sources';
    }

    public function label(): string
    {
        return 'Sumber Dana';
    }

    public function singularLabel(): string
    {
        return 'Sumber Dana';
    }

    public function model(): string
    {
        return FundingSource::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'placeholder' => 'APBD'],
            ['name' => 'name', 'label' => 'Nama sumber dana', 'type' => 'text', 'required' => true],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [['key' => 'name', 'label' => 'Sumber dana']];
    }

    public function rules(?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('funding_sources')->ignore($record)],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    public function searchColumns(): array
    {
        return ['code', 'name'];
    }

    public function orderColumn(): string
    {
        return 'id';
    }

    public function display(Model $record): array
    {
        return ['name' => $record->name, 'code' => $record->code];
    }
}
