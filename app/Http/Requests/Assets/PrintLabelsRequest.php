<?php

namespace App\Http\Requests\Assets;

use App\Models\Asset;
use App\Models\LabelPrint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PrintLabelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('printLabel', Asset::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', 'exists:assets,id'],
            'format' => ['required', 'in:50x25,a4'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('asset_ids')) {
                    return;
                }

                $assetIds = array_map('intval', (array) $this->input('asset_ids', []));
                $hasReprint = LabelPrint::query()->whereIn('asset_id', $assetIds)->exists();

                if ($hasReprint && mb_strlen(trim((string) $this->input('reason', ''))) < 5) {
                    $validator->errors()->add(
                        'reason',
                        'Alasan cetak ulang wajib diisi (minimal 5 karakter) karena terdapat label yang sudah pernah dicetak.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'asset_ids' => 'Daftar aset',
            'format' => 'Format label',
            'reason' => 'Alasan cetak ulang',
        ];
    }
}
