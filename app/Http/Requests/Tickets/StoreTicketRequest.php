<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketUsability;
use App\Enums\Urgency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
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
            'urgency' => ['required', Rule::enum(Urgency::class)],
            'symptom' => ['required', 'string', 'min:10', 'max:2000'],
            'usability' => ['required', Rule::enum(TicketUsability::class)],
            'photo' => ['nullable', 'file', 'image', 'max:10240'],
            'force' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'asset_id' => 'Aset',
            'urgency' => 'Urgensi',
            'symptom' => 'Gejala kerusakan',
            'usability' => 'Kelayakan pakai',
            'photo' => 'Foto kerusakan',
        ];
    }
}
