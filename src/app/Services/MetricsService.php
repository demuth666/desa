<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\LikePattern;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;

/**
 * Single source of truth for every indicator in PRD 4.4.
 *
 * The period and the optional letter type, officer, and status filters are
 * applied to diterima_at. Rejected and cancelled requests stay in the total
 * but are excluded from duration and lateness indicators.
 *
 * Duration and nearly-late indicators need timestamp arithmetic that differs
 * between PostgreSQL and MySQL, so they are calculated in PHP from a single
 * query per indicator instead of vendor-specific SQL. Counts use grouped
 * queries.
 */
final class MetricsService
{
    /**
     * @return array{
     *     total: int,
     *     completed: int,
     *     processing: int,
     *     received: int,
     *     rejected: int,
     *     cancelled: int,
     *     active: int,
     *     late: int,
     *     near_late: int,
     *     on_time: int,
     *     completion_rate: float,
     *     on_time_rate: float,
     *     duration_count: int,
     *     avg_duration_hours: float,
     *     median_duration_hours: float,
     *     max_duration_hours: float,
     *     survey_count: int,
     *     avg_survey_score: float
     * }
     */
    public function summary(MetricsFilter $filter): array
    {
        $now = CarbonImmutable::now();
        $counts = $this->statusCounts($filter);

        $total = array_sum($counts);
        $completed = $counts[RequestStatus::Selesai->value];
        $processing = $counts[RequestStatus::Diproses->value];
        $received = $counts[RequestStatus::Diterima->value];
        $revision = $counts[RequestStatus::PerluRevisi->value];
        $rejected = $counts[RequestStatus::Ditolak->value];
        $cancelled = $counts[RequestStatus::Dibatalkan->value];
        $active = $received + $processing + $revision;

        $late = $this->lateCounts($filter, $now);
        $nearLate = $this->nearLateCount($filter, $now);
        $onTime = max(0, $completed - $late['completed']);
        [$average, $median, $maximum, $durationCount] = $this->durationStats($filter);
        [$surveyCount, $surveyAverage] = $this->surveyStats($filter);

        $completionDenominator = $total - $cancelled;
        $completionRate = $completionDenominator > 0
            ? ($completed / $completionDenominator) * 100
            : 0.0;
        $onTimeRate = $completed > 0
            ? ($onTime / $completed) * 100
            : 0.0;

        return [
            'total' => $total,
            'completed' => $completed,
            'processing' => $processing,
            'received' => $received,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
            'active' => $active,
            'late' => $late['active'] + $late['completed'],
            'near_late' => $nearLate,
            'on_time' => $onTime,
            'completion_rate' => round($completionRate, 2),
            'on_time_rate' => round($onTimeRate, 2),
            'duration_count' => $durationCount,
            'avg_duration_hours' => $average,
            'median_duration_hours' => $median,
            'max_duration_hours' => $maximum,
            'survey_count' => $surveyCount,
            'avg_survey_score' => $surveyAverage,
        ];
    }

    /**
     * @return list<array{status: string, label: string, count: int}>
     */
    public function statusBreakdown(MetricsFilter $filter): array
    {
        $counts = $this->statusCounts($filter);

        return array_map(
            static fn (RequestStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => $counts[$status->value],
            ],
            RequestStatus::cases(),
        );
    }

    /**
     * @return list<array{
     *     letter_type_id: int,
     *     kode: string,
     *     nama: string,
     *     total: int,
     *     completed: int,
     *     late: int
     * }>
     */
    public function byLetterType(MetricsFilter $filter): array
    {
        $now = CarbonImmutable::now();

        $rows = $this->withStatusAggregates(
            $this->query($filter)->select('jenis_surat_id'),
            $now,
        )
            ->groupBy('jenis_surat_id')
            ->toBase()
            ->get()
            ->keyBy('jenis_surat_id');

        return LetterType::query()
            ->when(
                $filter->letterTypeId !== null,
                fn (Builder $query): Builder => $query->whereKey($filter->letterTypeId),
            )
            ->get(['id', 'kode', 'nama'])
            ->map(function (LetterType $letterType) use ($rows): array {
                $row = $rows->get($letterType->getKey());
                $completed = (int) ($row->completed ?? 0);
                $late = (int) ($row->late_completed ?? 0) + (int) ($row->late_active ?? 0);

                return [
                    'letter_type_id' => $letterType->getKey(),
                    'kode' => $letterType->kode,
                    'nama' => $letterType->nama,
                    'total' => (int) ($row->total ?? 0),
                    'completed' => $completed,
                    'late' => $late,
                ];
            })
            ->sort(static fn (array $left, array $right): int => ($right['total'] <=> $left['total'])
                ?: strcmp($left['nama'], $right['nama']))
            ->values()
            ->all();
    }

    /**
     * @return list<array{
     *     officer_id: int,
     *     name: string,
     *     role: string,
     *     role_label: string,
     *     handled: int,
     *     completed: int,
     *     late: int,
     *     avg_duration_hours: float
     * }>
     */
    public function byOfficer(MetricsFilter $filter): array
    {
        $now = CarbonImmutable::now();

        $rows = $this->withStatusAggregates(
            $this->query($filter)->whereNotNull('petugas_id')->select('petugas_id'),
            $now,
        )
            ->groupBy('petugas_id')
            ->toBase()
            ->get()
            ->keyBy('petugas_id');

        $durations = [];

        $completedRequests = $this->query($filter)
            ->where('status', RequestStatus::Selesai->value)
            ->whereNotNull('petugas_id')
            ->whereNotNull('selesai_at')
            ->get(['petugas_id', 'diterima_at', 'selesai_at']);

        foreach ($completedRequests as $request) {
            $duration = $this->durationHours($request);

            if ($duration === null) {
                continue;
            }

            $officerId = (int) $request->petugas_id;
            $durations[$officerId][] = $duration;
        }

        $officers = User::query()
            ->whereKey($rows->keys()->all())
            ->get(['id', 'name', 'role'])
            ->keyBy('id');

        return $rows
            ->map(function (object $row) use ($officers, $durations): ?array {
                $officer = $officers->get((int) $row->petugas_id);

                if ($officer === null) {
                    return null;
                }

                $officerDurations = $durations[(int) $row->petugas_id] ?? [];
                $average = $officerDurations === []
                    ? 0.0
                    : round(array_sum($officerDurations) / count($officerDurations), 2);

                return [
                    'officer_id' => $officer->getKey(),
                    'name' => $officer->name,
                    'role' => $officer->role->value,
                    'role_label' => $officer->role->label(),
                    'handled' => (int) $row->total,
                    'completed' => (int) $row->completed,
                    'late' => (int) $row->late_completed + (int) $row->late_active,
                    'avg_duration_hours' => $average,
                ];
            })
            ->filter()
            ->sort(static fn (array $left, array $right): int => ($right['handled'] <=> $left['handled'])
                ?: strcmp($left['name'], $right['name']))
            ->values()
            ->all();
    }

    /**
     * Daily, weekly, and monthly request counts for the same filter.
     *
     * Received counts are grouped by diterima_at; completed counts are grouped
     * by selesai_at so the chart shows both flows against their own dates.
     *
     * @return array{
     *     daily: list<array{start: string, end: string, received: int, completed: int}>,
     *     weekly: list<array{start: string, end: string, received: int, completed: int}>,
     *     monthly: list<array{start: string, end: string, received: int, completed: int}>
     * }
     */
    public function trends(MetricsFilter $filter): array
    {
        $received = $this->countsByDate($this->query($filter), 'diterima_at');
        $completed = $this->countsByDate(
            $this->query($filter, 'selesai_at')->where('status', RequestStatus::Selesai->value),
            'selesai_at',
        );

        return [
            'daily' => $this->dailyTrend($filter, $received, $completed),
            'weekly' => $this->weeklyTrend($filter, $received, $completed),
            'monthly' => $this->monthlyTrend($filter, $received, $completed),
        ];
    }

    /**
     * @param  array<string, int>  $received
     * @param  array<string, int>  $completed
     * @return list<array{start: string, end: string, received: int, completed: int}>
     */
    private function dailyTrend(MetricsFilter $filter, array $received, array $completed): array
    {
        $points = [];

        for ($day = $filter->start; $day->lessThanOrEqualTo($filter->end); $day = $day->addDay()) {
            $key = $day->toDateString();

            $points[] = [
                'start' => $key,
                'end' => $key,
                'received' => $received[$key] ?? 0,
                'completed' => $completed[$key] ?? 0,
            ];
        }

        return $points;
    }

    /**
     * @param  array<string, int>  $received
     * @param  array<string, int>  $completed
     * @return list<array{start: string, end: string, received: int, completed: int}>
     */
    private function weeklyTrend(MetricsFilter $filter, array $received, array $completed): array
    {
        $points = [];
        $cursor = $filter->start->startOfWeek(CarbonInterface::MONDAY);
        $lastWeek = $filter->end->endOfWeek(CarbonInterface::SUNDAY);

        while ($cursor->lessThanOrEqualTo($lastWeek)) {
            $weekEnd = $cursor->endOfWeek(CarbonInterface::SUNDAY);
            $bucketStart = $cursor->lessThan($filter->start) ? $filter->start : $cursor;
            $bucketEnd = $weekEnd->greaterThan($filter->end) ? $filter->end : $weekEnd;

            $points[] = [
                'start' => $bucketStart->toDateString(),
                'end' => $bucketEnd->toDateString(),
                'received' => $this->sumCounts($received, $bucketStart, $bucketEnd),
                'completed' => $this->sumCounts($completed, $bucketStart, $bucketEnd),
            ];

            $cursor = $cursor->addWeek();
        }

        return $points;
    }

    /**
     * @param  array<string, int>  $received
     * @param  array<string, int>  $completed
     * @return list<array{start: string, end: string, received: int, completed: int}>
     */
    private function monthlyTrend(MetricsFilter $filter, array $received, array $completed): array
    {
        $points = [];
        $cursor = $filter->start->startOfMonth();
        $lastMonth = $filter->end->endOfMonth();

        while ($cursor->lessThanOrEqualTo($lastMonth)) {
            $monthEnd = $cursor->endOfMonth();
            $bucketStart = $cursor->lessThan($filter->start) ? $filter->start : $cursor;
            $bucketEnd = $monthEnd->greaterThan($filter->end) ? $filter->end : $monthEnd;

            $points[] = [
                'start' => $bucketStart->toDateString(),
                'end' => $bucketEnd->toDateString(),
                'received' => $this->sumCounts($received, $bucketStart, $bucketEnd),
                'completed' => $this->sumCounts($completed, $bucketStart, $bucketEnd),
            ];

            $cursor = $cursor->addMonth();
        }

        return $points;
    }

    /**
     * @return array<string, int>
     */
    private function countsByDate(Builder $query, string $column): array
    {
        $rows = $query
            ->selectRaw('DATE('.$column.') as bucket')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupByRaw('DATE('.$column.')')
            ->toBase()
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->bucket] = (int) $row->aggregate;
        }

        return $counts;
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function sumCounts(array $counts, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $total = 0;

        for ($day = $start->startOfDay(); $day->lessThanOrEqualTo($end->startOfDay()); $day = $day->addDay()) {
            $total += $counts[$day->toDateString()] ?? 0;
        }

        return $total;
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(MetricsFilter $filter): array
    {
        $counts = array_fill_keys(
            array_map(static fn (RequestStatus $status): string => $status->value, RequestStatus::cases()),
            0,
        );

        $rows = $this->query($filter)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $status = (string) $row->status;

            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row->aggregate;
            }
        }

        return $counts;
    }

    /**
     * @param  Builder<ServiceRequest>  $query
     * @return Builder<ServiceRequest>
     */
    private function withStatusAggregates(Builder $query, CarbonImmutable $now): Builder
    {
        return $query
            ->selectRaw('COUNT(*) as total')
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed',
                [RequestStatus::Selesai->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN status = ? AND selesai_at > due_at THEN 1 ELSE 0 END) as late_completed',
                [RequestStatus::Selesai->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?, ?) AND due_at < ? THEN 1 ELSE 0 END) as late_active',
                [RequestStatus::Diterima->value, RequestStatus::Diproses->value, RequestStatus::PerluRevisi->value, $now],
            );
    }

    /**
     * @return array{active: int, completed: int}
     */
    private function lateCounts(MetricsFilter $filter, CarbonImmutable $now): array
    {
        $rows = $this->whereLate($this->query($filter), $now)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->get();

        $active = 0;
        $completed = 0;

        foreach ($rows as $row) {
            $status = (string) $row->status;

            if (in_array($status, [RequestStatus::Diterima->value, RequestStatus::Diproses->value, RequestStatus::PerluRevisi->value], true)) {
                $active += (int) $row->aggregate;
            } elseif ($status === RequestStatus::Selesai->value) {
                $completed += (int) $row->aggregate;
            }
        }

        return ['active' => $active, 'completed' => $completed];
    }

    /**
     * Apply the PRD 4.3 lateness rule to a query.
     *
     * @param  Builder<ServiceRequest>  $query
     * @return Builder<ServiceRequest>
     */
    private function whereLate(Builder $query, CarbonImmutable $now): Builder
    {
        return $query->where(function (Builder $query) use ($now): void {
            $query->where(function (Builder $query) use ($now): void {
                $query
                    ->whereIn('status', [RequestStatus::Diterima->value, RequestStatus::Diproses->value, RequestStatus::PerluRevisi->value])
                    ->where('due_at', '<', $now);
            })->orWhere(function (Builder $query): void {
                $query
                    ->where('status', RequestStatus::Selesai->value)
                    ->whereNotNull('selesai_at')
                    ->whereColumn('selesai_at', '>', 'due_at');
            });
        });
    }

    private function nearLateCount(MetricsFilter $filter, CarbonImmutable $now): int
    {
        return $this->activeQuery($filter)
            ->where('due_at', '>=', $now)
            ->get(['id', 'status', 'diterima_at', 'due_at'])
            ->filter(fn (ServiceRequest $request): bool => $this->isNearLate($request, $now))
            ->count();
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: int}
     */
    private function durationStats(MetricsFilter $filter): array
    {
        $durations = $this->completedDurations($filter);
        $count = count($durations);

        if ($count === 0) {
            return [0.0, 0.0, 0.0, 0];
        }

        sort($durations);

        $middle = intdiv($count, 2);
        $median = $count % 2 === 1
            ? $durations[$middle]
            : ($durations[$middle - 1] + $durations[$middle]) / 2;

        return [
            round(array_sum($durations) / $count, 2),
            round($median, 2),
            round($durations[$count - 1], 2),
            $count,
        ];
    }

    /**
     * @return list<float>
     */
    private function completedDurations(MetricsFilter $filter): array
    {
        $requests = $this->query($filter)
            ->where('status', RequestStatus::Selesai->value)
            ->whereNotNull('selesai_at')
            ->get(['diterima_at', 'selesai_at']);

        $durations = [];

        foreach ($requests as $request) {
            $duration = $this->durationHours($request);

            if ($duration !== null) {
                $durations[] = $duration;
            }
        }

        return $durations;
    }

    /**
     * Survey count and average score for the requests matching the filter.
     *
     * @return array{0: int, 1: float}
     */
    private function surveyStats(MetricsFilter $filter): array
    {
        $row = $this->surveyQuery($filter)
            ->selectRaw('COUNT(*) as aggregate')
            ->selectRaw('AVG(skor_rata) as average')
            ->toBase()
            ->first();

        $count = (int) ($row->aggregate ?? 0);
        $average = $count > 0 ? round((float) $row->average, 2) : 0.0;

        return [$count, $average];
    }

    /**
     * Latest written comments from surveys on the requests matching the filter.
     *
     * @return list<array{
     *     id: int,
     *     komentar: string,
     *     skor_rata: float,
     *     created_at: string|null,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string
     * }>
     */
    public function latestSurveyComments(MetricsFilter $filter, int $limit = 5): array
    {
        return $this->surveyQuery($filter)
            ->whereNotNull('komentar')
            ->where('komentar', '!=', '')
            ->with(['serviceRequest:id,nomor,nama_pemohon,jenis_surat_id', 'serviceRequest.letterType:id,nama'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (SatisfactionSurvey $survey): array => [
                'id' => $survey->getKey(),
                'komentar' => (string) $survey->komentar,
                'skor_rata' => round((float) $survey->skor_rata, 2),
                'created_at' => $survey->created_at?->toIso8601String(),
                'nomor' => $survey->serviceRequest->nomor,
                'nama_pemohon' => $survey->serviceRequest->nama_pemohon,
                'jenis_surat' => $survey->serviceRequest->letterType->nama,
            ])
            ->all();
    }

    /**
     * Surveys whose request matches the filter.
     *
     * Survey indicators follow the request period, like every other indicator,
     * so the dashboard score, rekap rows, and export always describe the same
     * request set even when a survey was filled after the period ended.
     *
     * @return Builder<SatisfactionSurvey>
     */
    private function surveyQuery(MetricsFilter $filter): Builder
    {
        return SatisfactionSurvey::query()
            ->whereIn('permohonan_id', $this->query($filter)->select('id'));
    }

    /**
     * All late requests in the period, including completed ones, ordered by
     * the most urgent deadline.
     *
     * @return list<array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     status: string,
     *     status_label: string,
     *     due_at: string,
     *     petugas: string|null,
     *     late: bool,
     *     near_late: bool,
     *     hours_remaining: float
     * }>
     */
    public function lateRequests(MetricsFilter $filter, int $limit = 10): array
    {
        $now = CarbonImmutable::now();

        return $this->whereLate($this->query($filter), $now)
            ->with(['letterType:id,nama', 'officer:id,name'])
            ->orderBy('due_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (ServiceRequest $request): array => $this->requestRow($request, $now))
            ->all();
    }

    /**
     * Active requests with less than 25 percent of their SLA left.
     *
     * @return list<array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     status: string,
     *     status_label: string,
     *     due_at: string,
     *     petugas: string|null,
     *     late: bool,
     *     near_late: bool,
     *     hours_remaining: float
     * }>
     */
    public function nearLateRequests(MetricsFilter $filter, int $limit = 10): array
    {
        $now = CarbonImmutable::now();

        return $this->activeQuery($filter)
            ->where('due_at', '>=', $now)
            ->with(['letterType:id,nama', 'officer:id,name'])
            ->orderBy('due_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (ServiceRequest $request): bool => $this->isNearLate($request, $now))
            ->take($limit)
            ->values()
            ->map(fn (ServiceRequest $request): array => $this->requestRow($request, $now))
            ->all();
    }

    /**
     * Active requests that need attention now: late first, then nearly late.
     *
     * @return list<array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     status: string,
     *     status_label: string,
     *     due_at: string,
     *     petugas: string|null,
     *     late: bool,
     *     near_late: bool,
     *     hours_remaining: float
     * }>
     */
    public function attentionRequests(MetricsFilter $filter, int $limit = 10): array
    {
        $now = CarbonImmutable::now();

        return $this->activeQuery($filter)
            ->with(['letterType:id,nama', 'officer:id,name'])
            ->orderBy('due_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (ServiceRequest $request): bool => $this->isLate($request, $now)
                || $this->isNearLate($request, $now))
            ->take($limit)
            ->values()
            ->map(fn (ServiceRequest $request): array => $this->requestRow($request, $now))
            ->all();
    }

    /**
     * Paginated report rows for the rekap page and the Excel export.
     *
     * @return LengthAwarePaginator<int, array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     petugas: string|null,
     *     status: string,
     *     diterima_at: string|null,
     *     selesai_at: string|null,
     *     due_at: string|null,
     *     duration_hours: float|null,
     *     lateness: string,
     *     skor_kepuasan: float|null
     * }>
     */
    public function reportRows(MetricsFilter $filter, int $perPage = 20): LengthAwarePaginator
    {
        $now = CarbonImmutable::now();

        return $this->reportQuery($filter)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (ServiceRequest $request): array => $this->reportRow($request, $now));
    }

    /**
     * Every report row for the active filter, in the same order as the screen,
     * streamed so the Excel export can write large result sets.
     *
     * @return LazyCollection<int, array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     petugas: string|null,
     *     status: string,
     *     diterima_at: string|null,
     *     selesai_at: string|null,
     *     due_at: string|null,
     *     duration_hours: float|null,
     *     lateness: string,
     *     skor_kepuasan: float|null
     * }>
     */
    public function reportRowsForExport(MetricsFilter $filter): LazyCollection
    {
        $now = CarbonImmutable::now();

        return $this->reportQuery($filter)
            ->lazy(500)
            ->map(fn (ServiceRequest $request): array => $this->reportRow($request, $now));
    }

    /**
     * @return Builder<ServiceRequest>
     */
    private function reportQuery(MetricsFilter $filter): Builder
    {
        return $this->query($filter)
            ->with([
                'letterType:id,nama',
                'officer:id,name',
                'village:id,nama',
                'satisfactionSurvey:id,permohonan_id,skor_rata',
            ])
            ->orderByDesc('diterima_at')
            ->orderByDesc('id');
    }

    /**
     * @return array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     petugas: string|null,
     *     status: string,
     *     diterima_at: string|null,
     *     selesai_at: string|null,
     *     due_at: string|null,
     *     duration_hours: float|null,
     *     lateness: string,
     *     skor_kepuasan: float|null
     * }
     */
    private function reportRow(ServiceRequest $request, CarbonImmutable $now): array
    {
        $duration = $request->status === RequestStatus::Selesai
            ? $this->durationHours($request)
            : null;

        if ($duration !== null) {
            $duration = round($duration, 2);
        }

        return [
            'id' => $request->getKey(),
            'nomor' => $request->nomor,
            'desa' => $request->village?->nama,
            'nama_pemohon' => $request->nama_pemohon,
            'jenis_surat' => $request->letterType->nama,
            'petugas' => $request->officer?->name,
            'status' => $request->status->value,
            'diterima_at' => $request->diterima_at?->toIso8601String(),
            'selesai_at' => $request->selesai_at?->toIso8601String(),
            'due_at' => $request->due_at?->toIso8601String(),
            'duration_hours' => $duration,
            'lateness' => $this->latenessState($request, $now),
            'skor_kepuasan' => $request->satisfactionSurvey !== null
                ? round((float) $request->satisfactionSurvey->skor_rata, 2)
                : null,
        ];
    }

    /**
     * @return 'late'|'on_time'|'within_sla'|'not_applicable'
     */
    private function latenessState(ServiceRequest $request, CarbonImmutable $now): string
    {
        return match ($request->status) {
            RequestStatus::Selesai => $this->isLate($request, $now) ? 'late' : 'on_time',
            RequestStatus::Diterima, RequestStatus::Diproses, RequestStatus::PerluRevisi => $this->isLate($request, $now) ? 'late' : 'within_sla',
            RequestStatus::Ditolak, RequestStatus::Dibatalkan => 'not_applicable',
        };
    }

    /**
     * @return array{
     *     id: int,
     *     nomor: string,
     *     nama_pemohon: string,
     *     jenis_surat: string,
     *     status: string,
     *     status_label: string,
     *     due_at: string,
     *     petugas: string|null,
     *     late: bool,
     *     near_late: bool,
     *     hours_remaining: float
     * }
     */
    private function requestRow(ServiceRequest $request, CarbonImmutable $now): array
    {
        return [
            'id' => $request->getKey(),
            'nomor' => $request->nomor,
            'desa' => $request->village?->nama,
            'nama_pemohon' => $request->nama_pemohon,
            'jenis_surat' => $request->letterType->nama,
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'due_at' => $request->due_at->toIso8601String(),
            'petugas' => $request->officer?->name,
            'late' => $this->isLate($request, $now),
            'near_late' => $this->isNearLate($request, $now),
            'hours_remaining' => round(
                ($request->due_at->getTimestamp() - $now->getTimestamp()) / 3600,
                2,
            ),
        ];
    }

    /**
     * @return Builder<ServiceRequest>
     */
    private function activeQuery(MetricsFilter $filter): Builder
    {
        return $this->query($filter)
            ->whereIn('status', [RequestStatus::Diterima->value, RequestStatus::Diproses->value, RequestStatus::PerluRevisi->value]);
    }

    private function isLate(ServiceRequest $request, CarbonImmutable $now): bool
    {
        return match ($request->status) {
            RequestStatus::Diterima, RequestStatus::Diproses, RequestStatus::PerluRevisi => $now->getTimestamp() > $request->due_at->getTimestamp(),
            RequestStatus::Selesai => $request->selesai_at !== null
                && $request->selesai_at->getTimestamp() > $request->due_at->getTimestamp(),
            RequestStatus::Ditolak, RequestStatus::Dibatalkan => false,
        };
    }

    /**
     * Duration in hours for a finished request, or null when it is not finished.
     */
    private function durationHours(ServiceRequest $request): ?float
    {
        if ($request->diterima_at === null || $request->selesai_at === null) {
            return null;
        }

        return ($request->selesai_at->getTimestamp() - $request->diterima_at->getTimestamp()) / 3600;
    }

    private function isNearLate(ServiceRequest $request, CarbonImmutable $now): bool
    {
        if (! in_array($request->status, [RequestStatus::Diterima, RequestStatus::Diproses, RequestStatus::PerluRevisi], true)) {
            return false;
        }

        $slaSeconds = $request->due_at->getTimestamp() - $request->diterima_at->getTimestamp();

        if ($slaSeconds <= 0) {
            return false;
        }

        $remainingSeconds = $request->due_at->getTimestamp() - $now->getTimestamp();

        return $remainingSeconds >= 0 && $remainingSeconds < $slaSeconds * 0.25;
    }

    /**
     * @return Builder<ServiceRequest>
     */
    private function query(MetricsFilter $filter, string $periodColumn = 'diterima_at'): Builder
    {
        return ServiceRequest::query()
            ->whereBetween($periodColumn, [$filter->start, $filter->end])
            ->when(
                $filter->villageId !== null,
                fn (Builder $query): Builder => $query->where('desa_id', $filter->villageId),
            )
            ->when(
                $filter->letterTypeId !== null,
                fn (Builder $query): Builder => $query->where('jenis_surat_id', $filter->letterTypeId),
            )
            ->when(
                $filter->officerId !== null,
                fn (Builder $query): Builder => $query->where('petugas_id', $filter->officerId),
            )
            ->when(
                $filter->status !== null,
                fn (Builder $query): Builder => $query->where('status', $filter->status->value),
            )
            ->when($filter->search !== null, function (Builder $query) use ($filter): void {
                $term = LikePattern::contains((string) $filter->search);

                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->whereLike('nomor', $term, false)
                        ->orWhereLike('nama_pemohon', $term, false);
                });
            })
            ->when(
                $filter->lateness === LatenessFilter::Late,
                fn (Builder $query): Builder => $this->whereLate($query, CarbonImmutable::now()),
            )
            ->when(
                $filter->lateness === LatenessFilter::OnTime,
                fn (Builder $query): Builder => $this->whereOnTime($query),
            );
    }

    /**
     * Completed requests finished at or before their deadline.
     *
     * Rejected and cancelled requests are never on time nor late (PRD 4.3), so
     * they stay outside the lateness filter.
     *
     * @param  Builder<ServiceRequest>  $query
     * @return Builder<ServiceRequest>
     */
    private function whereOnTime(Builder $query): Builder
    {
        return $query
            ->where('status', RequestStatus::Selesai->value)
            ->whereNotNull('selesai_at')
            ->whereColumn('selesai_at', '<=', 'due_at');
    }
}
