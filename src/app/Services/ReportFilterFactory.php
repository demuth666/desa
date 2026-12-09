<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Turn validated report query parameters into the shared metrics filter.
 */
final class ReportFilterFactory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function build(array $data, ?int $forcedVillageId = null): ReportCriteria
    {
        $period = (string) ($data['periode'] ?? 'month');
        $now = CarbonImmutable::now();

        [$start, $end] = match ($period) {
            'today' => [$now, $now],
            'week' => [$now->subDays(6), $now],
            'custom' => $this->customRange($data),
            default => [$now->startOfMonth(), $now],
        };

        $villageId = $forcedVillageId ?? (isset($data['desa_id']) ? (int) $data['desa_id'] : null);

        return new ReportCriteria(
            period: $period,
            filter: new MetricsFilter(
                start: $start,
                end: $end,
                letterTypeId: isset($data['jenis_surat_id']) ? (int) $data['jenis_surat_id'] : null,
                officerId: isset($data['petugas_id']) ? (int) $data['petugas_id'] : null,
                status: $this->status($data),
                search: isset($data['q']) ? (string) $data['q'] : null,
                lateness: $this->lateness($data),
                villageId: $villageId,
            ),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function customRange(array $data): array
    {
        if (! isset($data['start'], $data['end'])) {
            throw new InvalidArgumentException('Rentang kustom membutuhkan tanggal awal dan akhir.');
        }

        return [
            CarbonImmutable::parse((string) $data['start']),
            CarbonImmutable::parse((string) $data['end']),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function status(array $data): ?RequestStatus
    {
        return isset($data['status']) ? RequestStatus::from((string) $data['status']) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function lateness(array $data): ?LatenessFilter
    {
        return isset($data['keterlambatan']) ? LatenessFilter::from((string) $data['keterlambatan']) : null;
    }
}
