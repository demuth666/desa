<?php

declare(strict_types=1);

namespace App\Enums;

enum RequestStatus: string
{
    case Diterima = 'diterima';
    case Diproses = 'diproses';
    case PerluRevisi = 'perlu_revisi';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Diterima => 'Diterima',
            self::Diproses => 'Diproses',
            self::PerluRevisi => 'Perlu Revisi',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function isFinal(): bool
    {
        return match ($this) {
            self::Diterima, self::Diproses, self::PerluRevisi => false,
            self::Selesai, self::Ditolak, self::Dibatalkan => true,
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Diterima => [self::Diproses, self::PerluRevisi, self::Ditolak, self::Dibatalkan],
            self::Diproses => [self::Selesai, self::PerluRevisi, self::Ditolak],
            self::PerluRevisi => [self::Diterima, self::Diproses, self::Ditolak, self::Dibatalkan],
            self::Selesai, self::Ditolak, self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }
}
