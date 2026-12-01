<?php

namespace App\Http\Requests\Assets;

use App\Enums\AttachmentCategory;
use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $asset = $this->route('asset');

        return $asset instanceof Asset && ($this->user()?->can('uploadAttachment', $asset) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(AttachmentCategory::class)],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'Lampiran harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran lampiran maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => 'Kategori dokumen',
            'file' => 'Berkas lampiran',
        ];
    }
}
