<?php

namespace App\Enums;

enum AssetStatus: string
{
    case TERDAFTAR_DRAFT = 'TERDAFTAR_DRAFT';
    case SIAP_PAKAI = 'SIAP_PAKAI';
    case DALAM_PERBAIKAN = 'DALAM_PERBAIKAN';
    case TIDAK_LAIK_PAKAI = 'TIDAK_LAIK_PAKAI';
    case DALAM_MUTASI = 'DALAM_MUTASI';
    case DIPINJAM = 'DIPINJAM';
    case DIUSULKAN_HAPUS = 'DIUSULKAN_HAPUS';
    case DIHAPUSKAN = 'DIHAPUSKAN';

    public function label(): string
    {
        return match ($this) {
            self::TERDAFTAR_DRAFT => 'Draf',
            self::SIAP_PAKAI => 'Siap Pakai',
            self::DALAM_PERBAIKAN => 'Dalam Perbaikan',
            self::TIDAK_LAIK_PAKAI => 'Tidak Laik Pakai',
            self::DALAM_MUTASI => 'Dalam Mutasi',
            self::DIPINJAM => 'Dipinjam',
            self::DIUSULKAN_HAPUS => 'Diusulkan Hapus',
            self::DIHAPUSKAN => 'Dihapuskan',
        };
    }
}
