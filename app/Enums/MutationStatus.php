<?php

namespace App\Enums;

enum MutationStatus: string
{
    case DIAJUKAN = 'DIAJUKAN';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';
    case DITERIMA = 'DITERIMA';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DISETUJUI => 'Disetujui (Siap Serah Terima)',
            self::DITOLAK => 'Ditolak',
            self::DITERIMA => 'Diterima',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }
}
