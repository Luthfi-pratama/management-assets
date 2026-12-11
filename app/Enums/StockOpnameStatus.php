<?php

namespace App\Enums;

enum StockOpnameStatus: string
{
    case DRAF = 'DRAF';
    case BERJALAN = 'BERJALAN';
    case REKONSILIASI = 'REKONSILIASI';
    case DITUTUP = 'DITUTUP';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::BERJALAN => 'Berjalan',
            self::REKONSILIASI => 'Rekonsiliasi',
            self::DITUTUP => 'Ditutup',
        };
    }
}
