<?php

namespace App\Http\Requests\Receipts;

use App\Models\AssetReceipt;

class StoreAssetReceiptRequest extends ReceiptFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AssetReceipt::class) ?? false;
    }

    protected function editingReceipt(): ?AssetReceipt
    {
        return null;
    }
}
