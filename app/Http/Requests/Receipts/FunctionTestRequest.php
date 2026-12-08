<?php

namespace App\Http\Requests\Receipts;

use App\Enums\FunctionTestResult;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FunctionTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $receipt = $this->route('receipt');
        $item = $this->route('item');

        return $receipt instanceof AssetReceipt
            && $item instanceof AssetReceiptItem
            && ($this->user()?->can('functionTest', [$receipt, $item]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'function_test_result' => ['required', Rule::enum(FunctionTestResult::class)],
            'function_test_notes' => [
                Rule::when(
                    $this->input('function_test_result') === FunctionTestResult::TIDAK_LULUS->value,
                    ['required', 'string', 'min:5', 'max:2000'],
                    ['nullable', 'string', 'max:2000'],
                ),
            ],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'function_test_notes.required' => 'Catatan uji fungsi (termasuk tindak lanjut retur vendor) wajib diisi bila hasil Tidak Lulus.',
            'attachment.mimes' => 'Lampiran uji fungsi harus berformat PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran uji fungsi maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'function_test_result' => 'Hasil uji fungsi',
            'function_test_notes' => 'Catatan uji fungsi',
            'attachment' => 'Lampiran uji fungsi',
        ];
    }
}
