<?php

namespace App\Enums;

enum AttachmentCategory: string
{
    case FOTO = 'FOTO';
    case BAST = 'BAST';
    case MANUAL = 'MANUAL';
    case SERTIFIKAT = 'SERTIFIKAT';
    case BERITA_ACARA = 'BERITA_ACARA';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::FOTO => 'Foto Aset',
            self::BAST => 'Dokumen BAST',
            self::MANUAL => 'Manual Book',
            self::SERTIFIKAT => 'Sertifikat',
            self::BERITA_ACARA => 'Berita Acara',
            self::LAINNYA => 'Lainnya',
        };
    }
}
