<?php

namespace App\Exports\Sheets;

use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\Vendor;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class AssetImportReferenceSheet implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Referensi Master';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Jenis Master', 'Kode / Nama Dipakai di Impor', 'Keterangan / Unit'];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        $rows = [
            ['PETUNJUK', 'kode_inventaris', 'Opsional. Kosongkan untuk pembangkitan kode otomatis.'],
            ['PETUNJUK', 'tanggal_perolehan', 'Wajib format YYYY-MM-DD (mis. 2026-01-15), tidak boleh tanggal masa depan.'],
            ['PETUNJUK', 'nilai_perolehan', 'Wajib angka >= 0 (tanpa Rp atau titik ribuan).'],
            ['PETUNJUK', 'wajib_kalibrasi', 'Opsional: YA atau TIDAK (kosong = ikut default sub-kategori).'],
        ];

        AssetSubcategory::query()->with('category')->where('is_active', true)->orderBy('code')
            ->each(function (AssetSubcategory $sub) use (&$rows): void {
                $rows[] = ['Sub-kategori', $sub->code, "{$sub->name} ({$sub->category->name})"];
            });

        BmdCode::query()->where('is_active', true)->orderBy('code')
            ->each(function (BmdCode $bmd) use (&$rows): void {
                $rows[] = ['Kode BMD', $bmd->code, $bmd->name];
            });

        Brand::query()->where('is_active', true)->orderBy('name')
            ->each(function (Brand $brand) use (&$rows): void {
                $rows[] = ['Merek', $brand->name, ''];
            });

        Room::query()->with('unit')->where('is_active', true)->orderBy('code')
            ->each(function (Room $room) use (&$rows): void {
                $rows[] = ['Ruangan', $room->code, "{$room->name} — Unit {$room->unit->code}"];
            });

        FundingSource::query()->where('is_active', true)->orderBy('code')
            ->each(function (FundingSource $source) use (&$rows): void {
                $rows[] = ['Sumber Dana', $source->code, $source->name];
            });

        Vendor::query()->where('is_active', true)->orderBy('name')
            ->each(function (Vendor $vendor) use (&$rows): void {
                $rows[] = ['Vendor', $vendor->name, $vendor->contact_person ?? ''];
            });

        return $rows;
    }
}
