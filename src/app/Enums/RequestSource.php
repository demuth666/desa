<?php

declare(strict_types=1);

namespace App\Enums;

enum RequestSource: string
{
    case Warga = 'warga';
    case Manual = 'manual';
    case Import = 'import';

    public function label(): string
    {
        return match ($this) {
            self::Warga => 'Warga',
            self::Manual => 'Manual',
            self::Import => 'Impor',
        };
    }
}
