<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case PerangkatDesa = 'perangkat_desa';
    case KepalaDesa = 'kepala_desa';
    case Warga = 'warga';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::PerangkatDesa => 'Perangkat Desa',
            self::KepalaDesa => 'Kepala Desa',
            self::Warga => 'Warga',
        };
    }
}
