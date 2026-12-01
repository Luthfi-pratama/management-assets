<?php

namespace App\Enums;

enum AssetImportStatus: string
{
    case PREVIEW = 'PREVIEW';
    case SELESAI = 'SELESAI';
    case GAGAL = 'GAGAL';

    public function label(): string
    {
        return match ($this) {
            self::PREVIEW => 'Pratinjau',
            self::SELESAI => 'Selesai',
            self::GAGAL => 'Gagal',
        };
    }
}
