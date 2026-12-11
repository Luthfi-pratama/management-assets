<?php

namespace App\Enums;

enum StockOpnameFollowUp: string
{
    case TIDAK_ADA = 'TIDAK_ADA';
    case MUTASI = 'MUTASI';
    case CETAK_ULANG_LABEL = 'CETAK_ULANG_LABEL';
    case USULAN_HAPUS = 'USULAN_HAPUS';
    case DICARI_ULANG = 'DICARI_ULANG';
    case LOKASI_BENAR = 'LOKASI_BENAR';

    public function label(): string
    {
        return match ($this) {
            self::TIDAK_ADA => 'Belum Ditentukan',
            self::MUTASI => 'Ajukan Mutasi Lokasi',
            self::CETAK_ULANG_LABEL => 'Cetak Ulang Label QR',
            self::USULAN_HAPUS => 'Usulkan Penghapusan (Hilang)',
            self::DICARI_ULANG => 'Dicari Ulang',
            self::LOKASI_BENAR => 'Lokasi Sistem Sudah Benar',
        };
    }
}
