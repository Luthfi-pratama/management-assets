<?php

namespace App\Enums;

enum StockOpnameItemResult: string
{
    case BELUM_DICEK = 'BELUM_DICEK';
    case SESUAI = 'SESUAI';
    case LOKASI_LAIN = 'LOKASI_LAIN';
    case TIDAK_DITEMUKAN = 'TIDAK_DITEMUKAN';

    public function label(): string
    {
        return match ($this) {
            self::BELUM_DICEK => 'Belum Dicek',
            self::SESUAI => 'Sesuai',
            self::LOKASI_LAIN => 'Lokasi Lain',
            self::TIDAK_DITEMUKAN => 'Tidak Ditemukan',
        };
    }
}
