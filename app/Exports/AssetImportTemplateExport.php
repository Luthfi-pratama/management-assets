<?php

namespace App\Exports;

use App\Exports\Sheets\AssetImportHeaderSheet;
use App\Exports\Sheets\AssetImportReferenceSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AssetImportTemplateExport implements Export, WithMultipleSheets
{
    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        return [
            new AssetImportHeaderSheet,
            new AssetImportReferenceSheet,
        ];
    }
}
