<?php

namespace App\Http\Requests\Tickets;

use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketWorkRequest extends FormRequest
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
            'status' => [
                'nullable',
                Rule::in([
                    TicketStatus::DIKERJAKAN->value,
                    TicketStatus::MENUNGGU_SUKU_CADANG->value,
                    TicketStatus::DI_VENDOR->value,
                ]),
            ],
            'diagnosis' => ['nullable', 'string', 'max:3000'],
            'action_taken' => ['nullable', 'string', 'max:3000'],
            'spare_parts' => ['nullable', 'string', 'max:2000'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'sent_to_vendor_at' => ['nullable', 'date'],
            'returned_from_vendor_at' => ['nullable', 'date', 'after_or_equal:sent_to_vendor_at'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'Status pengerjaan',
            'diagnosis' => 'Diagnosa',
            'action_taken' => 'Tindakan perbaikan',
            'spare_parts' => 'Suku cadang',
            'cost' => 'Biaya perbaikan',
            'vendor_id' => 'Vendor',
            'sent_to_vendor_at' => 'Tanggal kirim ke vendor',
            'returned_from_vendor_at' => 'Tanggal kembali dari vendor',
            'note' => 'Catatan',
        ];
    }
}
