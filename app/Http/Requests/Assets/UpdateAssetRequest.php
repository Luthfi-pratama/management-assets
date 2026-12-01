<?php

namespace App\Http\Requests\Assets;

use App\Models\Asset;

class UpdateAssetRequest extends AssetFormRequest
{
    public function authorize(): bool
    {
        $asset = $this->editingAsset();

        return $asset !== null && ($this->user()?->can('update', $asset) ?? false);
    }

    protected function editingAsset(): ?Asset
    {
        $asset = $this->route('asset');

        return $asset instanceof Asset ? $asset : null;
    }
}
