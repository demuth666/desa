<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\LetterType;
use Carbon\CarbonImmutable;

final class ServiceRequestRules
{
    /**
     * Build the SD-YYYYMMDD-0001 request number for a received date.
     */
    public static function number(CarbonImmutable $receivedAt, int $sequence): string
    {
        return 'SD-'.$receivedAt->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Snapshot the deadline from the letter type SLA at creation time.
     */
    public static function dueAt(CarbonImmutable $receivedAt, LetterType $letterType): CarbonImmutable
    {
        return $receivedAt->addHours($letterType->sla_jam);
    }
}
