<?php

namespace App\Enums;

enum MaintenanceResult: string
{
    case LULUS = 'LULUS';
    case LULUS_DENGAN_CATATAN = 'LULUS_DENGAN_CATATAN';
    case TIDAK_LULUS = 'TIDAK_LULUS';

    public function label(): string
    {
        return match ($this) {
            self::LULUS => 'Lulus',
            self::LULUS_DENGAN_CATATAN => 'Lulus dengan Catatan',
            self::TIDAK_LULUS => 'Tidak Lulus',
        };
    }
}
