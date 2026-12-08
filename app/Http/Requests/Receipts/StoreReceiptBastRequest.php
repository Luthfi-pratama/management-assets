<?php

namespace App\Http\Requests\Receipts;

use App\Models\AssetReceipt;
use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptBastRequest extends FormRequest
{
    public function authorize(): bool
    {
        $receipt = $this->route('receipt');

        return $receipt instanceof AssetReceipt
            && ($this->user()?->can('uploadBast', $receipt) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'Dokumen BAST harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran dokumen BAST maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'Dokumen BAST',
        ];
    }
}
