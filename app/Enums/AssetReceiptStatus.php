<?php

namespace App\Enums;

enum AssetReceiptStatus: string
{
    case DRAF = 'DRAF';
    case MENUNGGU_UJI_FUNGSI = 'MENUNGGU_UJI_FUNGSI';
    case MENUNGGU_KONFIRMASI_UNIT = 'MENUNGGU_KONFIRMASI_UNIT';
    case SELESAI = 'SELESAI';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::MENUNGGU_UJI_FUNGSI => 'Menunggu Uji Fungsi',
            self::MENUNGGU_KONFIRMASI_UNIT => 'Menunggu Konfirmasi Unit',
            self::SELESAI => 'Selesai',
        };
    }
}
