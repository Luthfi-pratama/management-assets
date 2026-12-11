<?php

namespace App\Enums;

enum TicketFunctionTestResult: string
{
    case LAIK = 'LAIK';
    case TIDAK_LAIK = 'TIDAK_LAIK';

    public function label(): string
    {
        return match ($this) {
            self::LAIK => 'Laik Pakai',
            self::TIDAK_LAIK => 'Tidak Laik Pakai',
        };
    }
}
