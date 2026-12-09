<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Exports\ReportExport;
use App\Http\Requests\Report\ListReportRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Models\Village;
use App\Services\MetricsService;
use App\Services\ReportFilterFactory;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $forcedVillageId = $actor->isVillageScoped() ? $actor->desa_id : null;
        $criteria = $reportFilterFactory->build($data, $forcedVillageId);
        $filter = $criteria->filter;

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

        return Inertia::render('rekap/index', [
            'requests' => $metrics->reportRows($filter),
            'summary' => $metrics->summary($filter),
            'periodLabel' => $criteria->label(),
            'canFilterVillage' => $actor->role === UserRole::Admin,
            'villages' => $villages,
            'filters' => [
                'periode' => $criteria->period,
                'start' => $filter->start->toDateString(),
                'end' => $filter->end->toDateString(),
                'q' => $filter->search ?? '',
                'jenis_surat_id' => isset($data['jenis_surat_id']) ? (string) $data['jenis_surat_id'] : '',
                'status' => isset($data['status']) ? (string) $data['status'] : '',
                'petugas_id' => isset($data['petugas_id']) ? (string) $data['petugas_id'] : '',
                'keterlambatan' => isset($data['keterlambatan']) ? (string) $data['keterlambatan'] : '',
                'desa_id' => $actor->role === UserRole::Admin && $filter->villageId !== null
                    ? (string) $filter->villageId
                    : '',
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
                ->whereIn('role', UserRole::officerRoleValues())
                ->when(
                    $filter->villageId !== null,
                    fn ($query) => $query->where(function ($sub) use ($filter): void {
                        $sub->where('desa_id', $filter->villageId)->orWhere('role', UserRole::Admin->value);
                    }),
                )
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

    /**
     * Download the report as an Excel workbook with data and summary sheets.
     */
    public function export(
        ListReportRequest $request,
        ReportFilterFactory $reportFilterFactory,
        MetricsService $metrics,
    ): BinaryFileResponse {
        /** @var User $actor */
        $actor = $request->user();
        $forcedVillageId = $actor->isVillageScoped() ? $actor->desa_id : null;
        $criteria = $reportFilterFactory->build($request->validated(), $forcedVillageId);
        $filter = $criteria->filter;

        return Excel::download(
            new ReportExport(
                rows: $metrics->reportRowsForExport($filter),
                summary: $metrics->summary($filter),
                criteria: $criteria,
            ),
            sprintf(
                'rekap-pelayanan-%s_%s.xlsx',
                $filter->start->toDateString(),
                $filter->end->toDateString(),
            ),
        );
    }
}
