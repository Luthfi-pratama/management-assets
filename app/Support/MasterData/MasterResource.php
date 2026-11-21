<?php

namespace App\Support\MasterData;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Describes one master data type (fields, validation, table columns) so a single
 * controller and page can manage all of them (PRD FR-01.3).
 *
 * @template TModel of Model
 */
abstract class MasterResource
{
    /** URL segment, e.g. "rooms". */
    abstract public function key(): string;

    /** Plural label shown in the tab. */
    abstract public function label(): string;

    /** Singular label used in titles and messages. */
    abstract public function singularLabel(): string;

    /** @return class-string<TModel> */
    abstract public function model(): string;

    /**
     * Form fields, in display order.
     *
     * @return list<array{name: string, label: string, type: string, required?: bool, options?: list<array{value: string|int, label: string}>, help?: string, placeholder?: string}>
     */
    abstract public function fields(): array;

    /**
     * Table columns; each key must exist in {@see display()}.
     *
     * @return list<array{key: string, label: string}>
     */
    abstract public function columns(): array;

    /**
     * Validation rules for create (`$record` null) or update.
     *
     * @param  TModel|null  $record
     * @return array<string, mixed>
     */
    abstract public function rules(?Model $record): array;

    /**
     * Human readable values for the table columns.
     *
     * @param  TModel  $record
     * @return array<string, string|int|bool|null>
     */
    abstract public function display(Model $record): array;

    /**
     * Columns matched by the search box.
     *
     * @return list<string>
     */
    public function searchColumns(): array
    {
        return ['name'];
    }

    /**
     * Relations eager loaded for the table.
     *
     * @return list<string>
     */
    public function with(): array
    {
        return [];
    }

    /** Whether the type can be switched on/off (no hard delete). */
    public function hasActiveFlag(): bool
    {
        return true;
    }

    /** Whether new records may be created (some types are fixed by the system). */
    public function canCreate(): bool
    {
        return true;
    }

    /**
     * @return Builder<TModel>
     */
    public function query(): Builder
    {
        return $this->model()::query()->with($this->with())->orderBy($this->orderColumn());
    }

    public function orderColumn(): string
    {
        return 'name';
    }

    /**
     * Raw field values used to pre-fill the edit form.
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    public function values(Model $record): array
    {
        return collect($this->fields())
            ->mapWithKeys(function (array $field) use ($record) {
                $value = $record->getAttribute($field['name']);

                return [$field['name'] => $value instanceof \BackedEnum ? $value->value : $value];
            })
            ->all();
    }

    /**
     * Attribute names for Indonesian validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect($this->fields())->mapWithKeys(fn (array $field) => [$field['name'] => $field['label']])->all();
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [];
    }

    /**
     * Data after validation, ready to persist.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function prepare(array $validated): array
    {
        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return [
            'key' => $this->key(),
            'label' => $this->label(),
            'singular_label' => $this->singularLabel(),
            'fields' => $this->fields(),
            'columns' => $this->columns(),
            'has_active_flag' => $this->hasActiveFlag(),
            'can_create' => $this->canCreate(),
        ];
    }

    /**
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    public function toRow(Model $record): array
    {
        return [
            'id' => $record->getKey(),
            'is_active' => $this->hasActiveFlag() ? (bool) $record->getAttribute('is_active') : null,
            'display' => $this->display($record),
            'values' => $this->values($record),
        ];
    }

    /**
     * @return array{name: string, label: string, type: string}
     */
    protected function activeField(): array
    {
        return ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean'];
    }

    /**
     * @param  iterable<Model>  $models
     * @return list<array{value: int, label: string}>
     */
    protected function optionsFrom(iterable $models, string $label = 'name'): array
    {
        return collect($models)
            ->map(fn (Model $model) => ['value' => $model->getKey(), 'label' => (string) $model->getAttribute($label)])
            ->values()
            ->all();
    }

    /**
     * @param  class-string<\BackedEnum>  $enum
     * @return list<array{value: string, label: string}>
     */
    protected function optionsFromEnum(string $enum): array
    {
        return collect($enum::cases())
            ->map(fn (\BackedEnum $case) => ['value' => $case->value, 'label' => method_exists($case, 'label') ? $case->label() : $case->name])
            ->all();
    }
}
