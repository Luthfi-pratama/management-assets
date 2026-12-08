<?php

namespace App\Enums;

enum PlannedExecutor: string
{
    case INTERNAL = 'INTERNAL';
    case VENDOR = 'VENDOR';
    case INSTITUSI_PENGUJI = 'INSTITUSI_PENGUJI';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => 'Internal IPSRS',
            self::VENDOR => 'Vendor',
            self::INSTITUSI_PENGUJI => 'Institusi Penguji',
        };
    }
}
