<?php

namespace App\Http\Requests\Maintenance;

use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecordRequest extends FormRequest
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
        $isCalibration = $this->input('type') === MaintenanceType::KALIBRASI->value;

        return [
            'schedule_id' => ['nullable', 'integer', 'exists:maintenance_schedules,id'],
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'type' => ['required', Rule::enum(MaintenanceType::class)],
            'performed_on' => ['required', 'date', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'executor_type' => ['required', Rule::enum(PlannedExecutor::class)],
            'executor_name' => ['required', 'string', 'max:255'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'result' => ['required', Rule::enum(MaintenanceResult::class)],
            'certificate_number' => [$isCalibration ? 'required' : 'nullable', 'string', 'max:100'],
            'certificate_valid_until' => ['nullable', 'date', 'after_or_equal:performed_on'],
            'certificate' => [$isCalibration ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'checklist_answers' => ['nullable', 'array'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'next_due_on' => ['nullable', 'date'],
            'next_due_override_reason' => ['nullable', 'string', 'max:1000'],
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
            'performed_on' => 'Tanggal pelaksanaan',
            'executor_type' => 'Jenis pelaksana',
            'executor_name' => 'Nama pelaksana',
            'result' => 'Hasil',
            'certificate_number' => 'Nomor sertifikat',
            'certificate_valid_until' => 'Masa berlaku sertifikat',
            'certificate' => 'Sertifikat kalibrasi',
            'cost' => 'Biaya',
            'notes' => 'Catatan',
            'next_due_on' => 'Tanggal jatuh tempo berikutnya',
            'next_due_override_reason' => 'Alasan perubahan jatuh tempo',
        ];
    }
}
