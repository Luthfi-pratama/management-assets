<?php

namespace App\Enums;

enum DisposalReasonType: string
{
    case RUSAK_BERAT = 'RUSAK_BERAT';
    case TIDAK_EKONOMIS = 'TIDAK_EKONOMIS';
    case HILANG = 'HILANG';
    case USANG = 'USANG';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::RUSAK_BERAT => 'Rusak Berat',
            self::TIDAK_EKONOMIS => 'Tidak Ekonomis Diperbaiki',
            self::HILANG => 'Hilang',
            self::USANG => 'Usang / Kedaluwarsa Teknologi',
            self::LAINNYA => 'Lainnya',
        };
    }
}
