<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The lateness filter used by reports (PRD F6).
 *
 * "Tepat waktu" only covers completed requests finished at or before due_at.
 * Rejected and cancelled requests are never on time nor late, so they only
 * appear when no lateness filter is applied.
 */
enum LatenessFilter: string
{
    case OnTime = 'tepat_waktu';
    case Late = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::OnTime => 'Tepat waktu',
            self::Late => 'Terlambat',
        };
    }
}
