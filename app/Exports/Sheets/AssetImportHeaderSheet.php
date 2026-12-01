<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class AssetImportHeaderSheet implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Data Aset';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'kode_inventaris',
            'nama_aset',
            'kode_subkategori',
            'kode_bmd',
            'merek',
            'model_tipe',
            'nomor_seri',
            'kode_ruangan',
            'tanggal_perolehan',
            'nilai_perolehan',
            'kode_sumber_dana',
            'umur_ekonomis_bulan',
            'nilai_residu',
            'nomor_kontrak',
            'nama_vendor',
            'garansi_mulai',
            'garansi_selesai',
            'nomor_izin_edar',
            'kelas_risiko',
            'wajib_kalibrasi',
            'tahun_pembuatan',
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return [];
    }
}
