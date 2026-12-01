<?php

namespace App\Http\Requests\Assets;

use App\Models\Asset;

class StoreAssetRequest extends AssetFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Asset::class) ?? false;
    }

    protected function editingAsset(): ?Asset
    {
        return null;
    }
}
