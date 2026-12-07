<?php

declare(strict_types=1);

namespace App\Enums;

enum PhotoBackground: string
{
    case TidakPerlu = 'tidak_perlu';
    case Biru = 'biru';
    case Merah = 'merah';
    case Bebas = 'bebas';

    public function label(): string
    {
        return match ($this) {
            self::TidakPerlu => 'Tidak diperlukan',
            self::Biru => 'Pas Foto 3x4 Latar Biru',
            self::Merah => 'Pas Foto 3x4 Latar Merah',
            self::Bebas => 'Pas Foto 3x4 (Biru atau Merah)',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $bg): array => [
                'value' => $bg->value,
                'label' => $bg->label(),
            ],
            self::cases(),
        );
    }
}
