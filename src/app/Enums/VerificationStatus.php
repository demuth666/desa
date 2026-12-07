<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationStatus: string
{
    case Menunggu = 'menunggu';
    case Disetujui = 'disetujui';
    case PerluRevisi = 'perlu_revisi';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu verifikasi Bidang Umum',
            self::Disetujui => 'Dokumen sesuai (Terverifikasi)',
            self::PerluRevisi => 'Perlu revisi dokumen/data',
        };
    }
}
