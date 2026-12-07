<?php

declare(strict_types=1);

namespace App\Enums;

enum RequestMessageType: string
{
    case Komentar = 'komentar';
    case RevisiDiminta = 'revisi_diminta';
    case RevisiDikirim = 'revisi_dikirim';
    case Verifikasi = 'verifikasi';

    public function label(): string
    {
        return match ($this) {
            self::Komentar => 'Pesan',
            self::RevisiDiminta => 'Permintaan revisi',
            self::RevisiDikirim => 'Revisi dikirim',
            self::Verifikasi => 'Verifikasi dokumen',
        };
    }
}
