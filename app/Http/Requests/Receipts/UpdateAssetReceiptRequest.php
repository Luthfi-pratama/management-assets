<?php

namespace App\Http\Requests\Receipts;

use App\Models\AssetReceipt;

class UpdateAssetReceiptRequest extends ReceiptFormRequest
{
    public function authorize(): bool
    {
        $receipt = $this->editingReceipt();

        return $receipt !== null && ($this->user()?->can('update', $receipt) ?? false);
    }

    protected function editingReceipt(): ?AssetReceipt
    {
        $receipt = $this->route('receipt');

        return $receipt instanceof AssetReceipt ? $receipt : null;
    }
}
