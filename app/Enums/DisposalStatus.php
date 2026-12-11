<?php

namespace App\Enums;

enum DisposalStatus: string
{
    case DRAF = 'DRAF';
    case MENUNGGU_REKOMENDASI_TEKNIS = 'MENUNGGU_REKOMENDASI_TEKNIS';
    case DIAJUKAN = 'DIAJUKAN';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::MENUNGGU_REKOMENDASI_TEKNIS => 'Menunggu Rekomendasi Teknis',
            self::DIAJUKAN => 'Diajukan',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
        };
    }
}
