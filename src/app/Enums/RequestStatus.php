<?php

declare(strict_types=1);

namespace App\Enums;

enum RequestStatus: string
{
    case Diterima = 'diterima';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Diterima => 'Diterima',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Diterima, self::Diproses => false,
            self::Selesai, self::Ditolak, self::Dibatalkan => true,
        };
    }
}
