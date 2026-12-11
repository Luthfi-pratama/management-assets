<?php

namespace App\Enums;

enum DisposalFollowUpType: string
{
    case PEMUSNAHAN = 'PEMUSNAHAN';
    case PENJUALAN = 'PENJUALAN';
    case HIBAH = 'HIBAH';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::PEMUSNAHAN => 'Pemusnahan',
            self::PENJUALAN => 'Penjualan / Lelang',
            self::HIBAH => 'Hibah',
            self::LAINNYA => 'Lainnya',
        };
    }
}
