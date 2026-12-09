<?php

declare(strict_types=1);

namespace App\Enums;

enum VillageDivision: string
{
    case Pemerintahan = 'pemerintahan';
    case Kesejahteraan = 'kesejahteraan';
    case Pelayanan = 'pelayanan';

    public function label(): string
    {
        return match ($this) {
            self::Pemerintahan => 'Kasi Pemerintahan',
            self::Kesejahteraan => 'Kasi Kesejahteraan',
            self::Pelayanan => 'Kasi Pelayanan',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $division): array => [
                'value' => $division->value,
                'label' => $division->label(),
            ],
            [
                self::Pemerintahan,
                self::Pelayanan,
                self::Kesejahteraan,
            ],
        );
    }
}
