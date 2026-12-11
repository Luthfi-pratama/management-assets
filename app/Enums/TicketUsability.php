<?php

namespace App\Enums;

enum TicketUsability: string
{
    case YA = 'YA';
    case TERBATAS = 'TERBATAS';
    case TIDAK = 'TIDAK';

    public function label(): string
    {
        return match ($this) {
            self::YA => 'Ya, masih bisa dipakai',
            self::TERBATAS => 'Terbatas',
            self::TIDAK => 'Tidak bisa dipakai',
        };
    }
}
