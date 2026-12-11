<?php

namespace App\Http\Requests\Tickets;

use App\Enums\AssetCondition;
use App\Enums\TicketFunctionTestResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteTicketRequest extends FormRequest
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
            'function_test_result' => ['required', Rule::enum(TicketFunctionTestResult::class)],
            'final_condition' => ['required', Rule::enum(AssetCondition::class)],
            'diagnosis' => ['nullable', 'string', 'max:3000'],
            'action_taken' => ['nullable', 'string', 'max:3000'],
            'spare_parts' => ['nullable', 'string', 'max:2000'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'function_test_result' => 'Hasil uji fungsi',
            'final_condition' => 'Kondisi akhir aset',
            'diagnosis' => 'Diagnosa',
            'action_taken' => 'Tindakan perbaikan',
            'spare_parts' => 'Suku cadang',
            'cost' => 'Biaya perbaikan',
            'attachment' => 'Lampiran berita acara / foto',
        ];
    }
}
