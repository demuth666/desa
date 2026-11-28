<?php

declare(strict_types=1);

namespace App\Support;

final class LikePattern
{
    /**
     * Build a contains pattern while escaping SQL LIKE wildcards.
     */
    public static function contains(string $value): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value).'%';
    }
}
