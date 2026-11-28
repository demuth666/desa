<?php

declare(strict_types=1);

namespace App\Services;

/**
 * The resolved period and metrics filter behind one report request.
 */
final readonly class ReportCriteria
{
    public function __construct(
        public string $period,
        public MetricsFilter $filter,
    ) {}

    public function label(): string
    {
        $start = $this->filter->start->locale('id');
        $end = $this->filter->end->locale('id');

        if ($start->isSameDay($end)) {
            return $start->translatedFormat('j F Y');
        }

        return $start->translatedFormat('j F Y').' – '.$end->translatedFormat('j F Y');
    }
}
