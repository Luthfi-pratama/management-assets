<?php

namespace App\Http\Requests\Settings;

use App\Support\Settings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates every system setting. Keys are dotted (e.g. `ticket.sla`) so the request
 * body is nested: `{ ticket: { sla: { KRITIS: { response_min: 30, ... } } } }`.
 */
class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return collect(array_keys(Settings::definitions()))
            ->flatMap(fn (string $key) => Settings::rulesFor($key))
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(Settings::definitions())
            ->mapWithKeys(fn (array $definition, string $key) => [$key => $definition['label']])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'work_hours.end.after' => 'Jam selesai harus setelah jam mulai.',
            '*.*.*.response_min.required' => 'Target respons wajib diisi.',
            '*.*.*.resolve_hours.required' => 'Target penyelesaian wajib diisi.',
        ];
    }
}
