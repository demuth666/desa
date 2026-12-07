<?php

declare(strict_types=1);

namespace App\Enums;

enum EducationLevel: string
{
    case TidakSekolah = 'tidak_sekolah';
    case SD = 'sd';
    case SMP = 'smp';
    case SMA = 'sma';
    case D1 = 'd1';
    case D2 = 'd2';
    case D3 = 'd3';
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';

    public function label(): string
    {
        return match ($this) {
            self::TidakSekolah => 'Tidak / Belum Sekolah',
            self::SD => 'SD / Sederajat',
            self::SMP => 'SMP / Sederajat',
            self::SMA => 'SMA / SMK / Sederajat',
            self::D1 => 'Diploma I (D1)',
            self::D2 => 'Diploma II (D2)',
            self::D3 => 'Diploma III (D3)',
            self::S1 => 'Sarjana (S1 / D4)',
            self::S2 => 'Magister (S2)',
            self::S3 => 'Doktor (S3)',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $level): array => [
                'value' => $level->value,
                'label' => $level->label(),
            ],
            self::cases(),
        );
    }
}
