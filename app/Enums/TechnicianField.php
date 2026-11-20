<?php

namespace App\Enums;

enum TechnicianField: string
{
    case ELEKTROMEDIS = 'ELEKTROMEDIS';
    case SARPRAS = 'SARPRAS';
    case IT = 'IT';

    public function label(): string
    {
        return match ($this) {
            self::ELEKTROMEDIS => 'Elektromedis',
            self::SARPRAS => 'Sarana & Prasarana',
            self::IT => 'Teknologi Informasi (IT)',
        };
    }
}
