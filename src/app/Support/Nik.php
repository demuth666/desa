<?php

declare(strict_types=1);

namespace App\Support;

final class Nik
{
    /**
     * Mask a NIK so only the first four and last four digits stay visible.
     */
    public static function mask(?string $nik): string
    {
        if ($nik === null || $nik === '') {
            return '-';
        }

        $length = strlen($nik);

        if ($length < 9) {
            return str_repeat('*', $length);
        }

        return substr($nik, 0, 4).str_repeat('*', $length - 8).substr($nik, -4);
    }
}
