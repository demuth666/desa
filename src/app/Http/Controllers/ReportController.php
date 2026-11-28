<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Requests\Report\ListReportRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\MetricsService;
use App\Services\ReportFilterFactory;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Show the report table and its aggregated summary for the active filters.
     */
    public function index(
        ListReportRequest $request,
        ReportFilterFactory $reportFilterFactory,
        MetricsService $metrics,
    ): Response {
        $data = $request->validated();
        $criteria = $reportFilterFactory->build($data);
        $filter = $criteria->filter;

        return Inertia::render('rekap/index', [
            'requests' => $metrics->reportRows($filter),
            'summary' => $metrics->summary($filter),
            'period' => [
                'key' => $criteria->period,
                'start' => $filter->start->toDateString(),
                'end' => $filter->end->toDateString(),
                'label' => $criteria->label(),
            ],
            'filters' => [
                'periode' => $criteria->period,
                'start' => $filter->start->toDateString(),
                'end' => $filter->end->toDateString(),
                'q' => $filter->search ?? '',
                'jenis_surat_id' => isset($data['jenis_surat_id']) ? (string) $data['jenis_surat_id'] : '',
                'status' => isset($data['status']) ? (string) $data['status'] : '',
                'petugas_id' => isset($data['petugas_id']) ? (string) $data['petugas_id'] : '',
                'keterlambatan' => isset($data['keterlambatan']) ? (string) $data['keterlambatan'] : '',
            ],
            'letterTypes' => LetterType::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'is_active'])
                ->map(fn (LetterType $letterType): array => [
                    'id' => $letterType->id,
                    'nama' => $letterType->nama,
                    'is_active' => $letterType->is_active,
                ]),
            'officers' => User::query()
                ->whereIn('role', [UserRole::Admin->value, UserRole::PerangkatDesa->value])
                ->orderBy('name')
                ->get(['id', 'name', 'is_active'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'is_active' => $user->is_active,
                ]),
            'statuses' => array_map(
                static fn (RequestStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                RequestStatus::cases(),
            ),
            'latenessOptions' => array_map(
                static fn (LatenessFilter $lateness): array => [
                    'value' => $lateness->value,
                    'label' => $lateness->label(),
                ],
                LatenessFilter::cases(),
            ),
        ]);
    }
}
