<?php

namespace App\Enums;

enum Urgency: string
{
    case RENDAH = 'RENDAH';
    case SEDANG = 'SEDANG';
    case TINGGI = 'TINGGI';
    case KRITIS = 'KRITIS';

    public function label(): string
    {
        return match ($this) {
            self::RENDAH => 'Rendah',
            self::SEDANG => 'Sedang',
            self::TINGGI => 'Tinggi',
            self::KRITIS => 'Kritis',
        };
    }
}
