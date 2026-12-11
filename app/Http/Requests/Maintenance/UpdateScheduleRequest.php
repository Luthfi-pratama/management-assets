<?php

namespace App\Http\Requests\Maintenance;

use App\Enums\PlannedExecutor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'interval_months' => ['required', 'integer', 'min:1', 'max:120'],
            'next_due_on' => ['required', 'date'],
            'planned_executor' => ['required', Rule::enum(PlannedExecutor::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'checklist_template_id' => ['nullable', 'integer', 'exists:pm_checklist_templates,id'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
