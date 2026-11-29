<?php

declare(strict_types=1);

namespace App\Exports;

use App\Services\ReportCriteria;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The aggregate numbers shown above the rekap table, using the same filter.
 */
final class ReportSummarySheet implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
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
        private readonly array $summary,
        private readonly ReportCriteria $criteria,
    ) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    /**
     * @return list<array<int, string|int|float>>
     */
    public function array(): array
    {
        $summary = $this->summary;
        $hasDurations = $summary['duration_count'] > 0;
        $hasCompleted = $summary['completed'] > 0;
        $hasSurveys = $summary['survey_count'] > 0;

        return [
            ['Ringkasan rekap pelayanan', ''],
            ['Periode', $this->criteria->label()],
            ['', ''],
            ['Indikator', 'Nilai'],
            ['Total permohonan', $summary['total']],
            ['Selesai', $summary['completed']],
            ['Diproses', $summary['processing']],
            ['Diterima', $summary['received']],
            ['Ditolak', $summary['rejected']],
            ['Dibatalkan', $summary['cancelled']],
            ['Masih berjalan', $summary['active']],
            ['Terlambat', $summary['late']],
            ['Hampir lewat batas', $summary['near_late']],
            ['Tepat waktu', $summary['on_time']],
            ['Tingkat penyelesaian (%)', $summary['total'] === 0 ? '—' : $summary['completion_rate']],
            ['Tingkat ketepatan waktu (%)', $hasCompleted ? $summary['on_time_rate'] : '—'],
            ['Permohonan selesai dengan durasi', $summary['duration_count']],
            ['Rata-rata durasi (jam)', $hasDurations ? $summary['avg_duration_hours'] : '—'],
            ['Median durasi (jam)', $hasDurations ? $summary['median_duration_hours'] : '—'],
            ['Durasi terlama (jam)', $hasDurations ? $summary['max_duration_hours'] : '—'],
            ['Survei terisi', $summary['survey_count']],
            ['Rata-rata skor kepuasan', $hasSurveys ? round($summary['avg_survey_score'], 2) : '—'],
        ];
    }

    /**
     * @return array<string, float|int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 38,
            'B' => 32,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF0C1338']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
            4 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FF0C1338']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFEDEFF3'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->getSheet()->getDelegate();

                $sheet->mergeCells('A1:B1');
                $sheet->getRowDimension(1)->setRowHeight(26);
            },
        ];
    }
}
