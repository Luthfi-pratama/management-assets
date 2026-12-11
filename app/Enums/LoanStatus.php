<?php

namespace App\Enums;

enum LoanStatus: string
{
    case DIAJUKAN = 'DIAJUKAN';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';
    case DIPINJAM = 'DIPINJAM';
    case DIKEMBALIKAN = 'DIKEMBALIKAN';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
            self::DIPINJAM => 'Dipinjam',
            self::DIKEMBALIKAN => 'Dikembalikan',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }
}
