<?php

namespace App\Support\MasterData\Resources;

use App\Enums\ReasonContext;
use App\Models\ReasonTemplate;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** @extends MasterResource<ReasonTemplate> */
class ReasonTemplateResource extends MasterResource
{
    public function key(): string
    {
        return 'reason-templates';
    }

    public function label(): string
    {
        return 'Alasan Standar';
    }

    public function singularLabel(): string
    {
        return 'Alasan Standar';
    }

    public function model(): string
    {
        return ReasonTemplate::class;
    }

    public function fields(): array
    {
        return [
            ['name' => 'context', 'label' => 'Konteks', 'type' => 'select', 'required' => true, 'options' => $this->optionsFromEnum(ReasonContext::class)],
            ['name' => 'text', 'label' => 'Teks alasan', 'type' => 'text', 'required' => true],
            $this->activeField(),
        ];
    }

    public function columns(): array
    {
        return [
            ['key' => 'text', 'label' => 'Alasan'],
            ['key' => 'context', 'label' => 'Konteks'],
        ];
    }

    public function rules(?Model $record): array
    {
        return [
            'context' => ['required', Rule::enum(ReasonContext::class)],
            'text' => ['required', 'string', 'min:5', 'max:255',
                Rule::unique('reason_templates')->where('context', request()->input('context'))->ignore($record)],
            'is_active' => ['boolean'],
        ];
    }

    public function searchColumns(): array
    {
        return ['text'];
    }

    public function orderColumn(): string
    {
        return 'context';
    }

    public function display(Model $record): array
    {
        return ['text' => $record->text, 'context' => $record->context?->label()];
    }
}
