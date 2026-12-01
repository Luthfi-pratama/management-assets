<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AssetRowsImport implements Import, SkipsUnknownSheets, WithMultipleSheets
{
    /**
     * @return array<int, Import>
     */
    public function sheets(): array
    {
        return [
            0 => new AssetRowsSheetImport,
        ];
    }

    public function onUnknownSheet(int|string $sheetName): void
    {
        // Reference sheet is intentionally ignored.
    }
}
