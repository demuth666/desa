<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The filter shared by every indicator and report.
 *
 * The period is inclusive. Request-volume indicators count diterima_at;
 * the completed series in the trend chart groups by selesai_at instead.
 * The search term matches the request number or applicant name, and the
 * lateness filter narrows the set to completed on-time or late requests.
 */
final readonly class MetricsFilter
{
    public CarbonImmutable $start;

    public CarbonImmutable $end;

    public ?string $search;

    public function __construct(
        CarbonImmutable $start,
        CarbonImmutable $end,
        public ?int $letterTypeId = null,
        public ?int $officerId = null,
        public ?RequestStatus $status = null,
        ?string $search = null,
        public ?LatenessFilter $lateness = null,
        public ?int $villageId = null,
    ) {
        $timezone = (string) config('app.timezone');

        $this->start = $start->setTimezone($timezone)->startOfDay();
        $this->end = $end->setTimezone($timezone)->endOfDay();

        $trimmedSearch = trim((string) $search);
        $this->search = $trimmedSearch !== '' ? $trimmedSearch : null;

        if ($this->end->lessThan($this->start)) {
            throw new InvalidArgumentException('Akhir periode tidak boleh sebelum awal periode.');
        }
    }
}
