<?php

namespace App\Http\Requests\Receipts;

use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use Illuminate\Foundation\Http\FormRequest;

class ReturnReceiptItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $receipt = $this->route('receipt');
        $item = $this->route('item');

        return $receipt instanceof AssetReceipt
            && $item instanceof AssetReceiptItem
            && ($this->user()?->can('returnItem', [$receipt, $item]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => 'Alasan retur',
        ];
    }
}
