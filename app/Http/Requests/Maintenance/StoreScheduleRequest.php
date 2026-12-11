<?php

namespace App\Http\Requests\Maintenance;

use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScheduleRequest extends FormRequest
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
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'type' => ['required', Rule::enum(MaintenanceType::class)],
            'interval_months' => ['required', 'integer', 'min:1', 'max:120'],
            'next_due_on' => ['required', 'date'],
            'planned_executor' => ['required', Rule::enum(PlannedExecutor::class)],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'checklist_template_id' => ['nullable', 'integer', 'exists:pm_checklist_templates,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'asset_id' => 'Aset',
            'type' => 'Jenis pemeliharaan',
            'interval_months' => 'Interval (bulan)',
            'next_due_on' => 'Tanggal jatuh tempo',
            'planned_executor' => 'Pelaksana rencana',
            'vendor_id' => 'Vendor',
            'checklist_template_id' => 'Template checklist',
        ];
    }
}
