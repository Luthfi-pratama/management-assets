<?php

namespace App\Enums;

enum ApprovalStep: string
{
    case PEJABAT = 'PEJABAT';
    case MANAJEMEN = 'MANAJEMEN';

    public function label(): string
    {
        return match ($this) {
            self::PEJABAT => 'Pejabat Persetujuan',
            self::MANAJEMEN => 'Manajemen RSUD',
        };
    }

    public function requiredRole(): string
    {
        return match ($this) {
            self::PEJABAT => 'PEJABAT_PERSETUJUAN',
            self::MANAJEMEN => 'MANAJEMEN',
        };
    }
}
