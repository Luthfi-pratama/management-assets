<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TabularReportExport implements FromCollection, WithHeadings
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|float>>  $rows
     */
    public function __construct(
        private readonly array $columns,
        private readonly array $rows,
    ) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return $this->columns;
    }
}
