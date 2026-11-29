<?php

declare(strict_types=1);

namespace App\Exports;

use App\Services\ReportCriteria;
use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * The Excel workbook behind the rekap export: one sheet with the filtered
 * rows and one with the same aggregates shown above the report table.
 */
final class ReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  LazyCollection<int, array{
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
     * }>  $rows
     * @param  array{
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
     * }  $summary
     */
    public function __construct(
        private readonly LazyCollection $rows,
        private readonly array $summary,
        private readonly ReportCriteria $criteria,
    ) {}

    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        return [
            new ReportDataSheet($this->rows),
            new ReportSummarySheet($this->summary, $this->criteria),
        ];
    }
}
