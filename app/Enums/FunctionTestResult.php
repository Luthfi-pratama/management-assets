<?php

namespace App\Enums;

enum FunctionTestResult: string
{
    case LULUS = 'LULUS';
    case TIDAK_LULUS = 'TIDAK_LULUS';

    public function label(): string
    {
        return match ($this) {
            self::LULUS => 'Lulus',
            self::TIDAK_LULUS => 'Tidak Lulus',
        };
    }
}
