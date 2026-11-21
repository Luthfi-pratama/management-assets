<?php

namespace App\Enums;

enum ReasonContext: string
{
    case MUTASI = 'MUTASI';
    case PENOLAKAN = 'PENOLAKAN';
    case PENGHAPUSAN = 'PENGHAPUSAN';
    case PEMBATALAN = 'PEMBATALAN';

    public function label(): string
    {
        return match ($this) {
            self::MUTASI => 'Mutasi',
            self::PENOLAKAN => 'Penolakan',
            self::PENGHAPUSAN => 'Penghapusan',
            self::PEMBATALAN => 'Pembatalan',
        };
    }
}
