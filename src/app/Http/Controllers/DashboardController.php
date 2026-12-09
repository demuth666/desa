<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Dashboard\DashboardFilterRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Village;
use App\Services\MetricsService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request, MetricsService $metrics): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $filter = $request->toMetricsFilter();
        [$start, $end] = $request->range();

        $earliest = ServiceRequest::query()
            ->when(
                $filter->villageId !== null,
                fn ($query) => $query->where('desa_id', $filter->villageId),
            )
            ->min('diterima_at');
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

        $villages = $actor->role === UserRole::Admin
            ? Village::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'is_active'])
                ->map(static fn (Village $village): array => [
                    'id' => $village->id,
                    'nama' => $village->nama,
                    'is_active' => $village->is_active,
                ])
                ->all()
            : [];

        return Inertia::render('dashboard', [
            'filters' => [
                'period' => $request->period(),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'desa_id' => $actor->role === UserRole::Admin && $filter->villageId !== null
                    ? (string) $filter->villageId
                    : '',
            ],
            'villages' => $villages,
            'canFilterVillage' => $actor->role === UserRole::Admin,
            'activeVillageName' => $actor->isVillageScoped() ? $actor->village?->nama : null,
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
