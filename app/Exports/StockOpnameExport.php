<?php

namespace App\Exports;

use App\Models\StockOpname;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StockOpnameExport implements FromCollection, WithHeadings
{
    public function __construct(
        private readonly StockOpname $opname,
    ) {}

    public function collection(): Collection
    {
        return $this->opname->items()
            ->with(['asset.unit', 'expectedRoom', 'foundRoom', 'checker'])
            ->get()
            ->map(fn ($item, $index) => [
                $index + 1,
                $item->asset?->inventory_code ?? '-',
                $item->asset?->name ?? '-',
                $item->asset?->unit?->name ?? '-',
                $item->expectedRoom?->name ?? '-',
                $item->foundRoom?->name ?? '-',
                $item->result->label(),
                $item->condition_found?->label() ?? '-',
                $item->label_ok ? 'OK' : 'Perlu Cetak Ulang',
                $item->follow_up->label(),
                $item->follow_up_ref ?? '-',
                $item->checker?->name ?? '-',
            ]);
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Inventaris',
            'Nama Aset',
            'Unit',
            'Ruangan Sistem',
            'Ruangan Ditemukan',
            'Hasil',
            'Kondisi Ditemukan',
            'Label QR',
            'Tindak Lanjut',
            'Referensi',
            'Petugas Cek',
        ];
    }
}
