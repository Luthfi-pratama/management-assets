<?php

namespace App\Enums;

enum MaintenanceType: string
{
    case PM = 'PM';
    case KALIBRASI = 'KALIBRASI';

    public function label(): string
    {
        return match ($this) {
            self::PM => 'Pemeliharaan Preventif',
            self::KALIBRASI => 'Kalibrasi',
        };
    }
}
