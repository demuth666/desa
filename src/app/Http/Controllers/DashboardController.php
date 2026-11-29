<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Dashboard\DashboardFilterRequest;
use App\Models\ServiceRequest;
use App\Services\MetricsService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request, MetricsService $metrics): Response
    {
        $filter = $request->toMetricsFilter();
        [$start, $end] = $request->range();

        $earliest = ServiceRequest::query()->min('diterima_at');
        $today = CarbonImmutable::now()->startOfDay();
        $limitStart = $earliest !== null
            ? CarbonImmutable::parse($earliest)->startOfDay()
            : $today;

        // PRD F5 wants every late request in the table, including the ones that
        // were already completed, plus the active requests that are nearly late.
        $attention = collect($metrics->lateRequests($filter, 10))
            ->merge($metrics->nearLateRequests($filter, 10))
            ->unique('id')
            ->sortBy('due_at')
            ->take(10)
            ->values()
            ->all();

        return Inertia::render('dashboard', [
            'filters' => [
                'period' => $request->period(),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'dateLimits' => [
                'start' => ($limitStart->lessThan($today) ? $limitStart : $today)->toDateString(),
                'end' => $today->toDateString(),
            ],
            'summary' => $metrics->summary($filter),
            'statuses' => $metrics->statusBreakdown($filter),
            'letterTypes' => $metrics->byLetterType($filter),
            'officers' => $metrics->byOfficer($filter),
            'attention' => $attention,
            'trends' => $metrics->trends($filter),
            'surveyComments' => $metrics->latestSurveyComments($filter),
        ]);
    }
}
