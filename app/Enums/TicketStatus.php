<?php

namespace App\Enums;

enum TicketStatus: string
{
    case BARU = 'BARU';
    case DITUGASKAN = 'DITUGASKAN';
    case DIKERJAKAN = 'DIKERJAKAN';
    case MENUNGGU_SUKU_CADANG = 'MENUNGGU_SUKU_CADANG';
    case DI_VENDOR = 'DI_VENDOR';
    case SELESAI = 'SELESAI';
    case DITUTUP = 'DITUTUP';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::BARU => 'Baru',
            self::DITUGASKAN => 'Ditugaskan',
            self::DIKERJAKAN => 'Dikerjakan',
            self::MENUNGGU_SUKU_CADANG => 'Menunggu Suku Cadang',
            self::DI_VENDOR => 'Di Vendor',
            self::SELESAI => 'Selesai',
            self::DITUTUP => 'Ditutup',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }
}
