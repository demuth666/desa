<?php

declare(strict_types=1);

namespace App\Exports;

use App\Enums\RequestStatus;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\LazyCollection;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One row per filtered request, in the same order as the rekap table.
 */
final class ReportDataSheet implements FromGenerator, WithColumnFormatting, WithColumnWidths, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    private const DATE_FORMAT = 'dd/mm/yyyy hh:mm';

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
     */
    public function __construct(private readonly LazyCollection $rows) {}

    public function title(): string
    {
        return 'Data permohonan';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor',
            'Tanggal diterima',
            'Pemohon',
            'Jenis surat',
            'Petugas',
            'Status',
            'Tanggal selesai',
            'Durasi (jam)',
            'Batas waktu',
            'Keterlambatan',
            'Skor kepuasan',
        ];
    }

    /**
     * @return Generator<int, array{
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
    public function generator(): Generator
    {
        yield from $this->rows;
    }

    /**
     * @param  array{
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
     * }  $row
     * @return list<string|float|int|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row['nomor'],
            $this->dateCell($row['diterima_at']),
            $row['nama_pemohon'],
            $row['jenis_surat'],
            $row['petugas'] ?? 'Belum diambil',
            RequestStatus::from($row['status'])->label(),
            $this->dateCell($row['selesai_at']),
            $row['duration_hours'],
            $this->dateCell($row['due_at']),
            $this->latenessLabel($row['lateness']),
            $row['skor_kepuasan'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => self::DATE_FORMAT,
            'G' => self::DATE_FORMAT,
            'H' => '0.00',
            'I' => self::DATE_FORMAT,
            'K' => '0.00',
        ];
    }

    /**
     * @return array<string, float|int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 19,
            'C' => 26,
            'D' => 32,
            'E' => 22,
            'F' => 13,
            'G' => 19,
            'H' => 13,
            'I' => 19,
            'J' => 17,
            'K' => 15,
        ];
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FF0C1338']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFEDEFF3'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER,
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

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
            },
        ];
    }

    private function dateCell(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $date = CarbonImmutable::parse($value)->setTimezone((string) config('app.timezone'));

        return ExcelDate::dateTimeToExcel($date);
    }

    private function latenessLabel(string $lateness): string
    {
        return match ($lateness) {
            'late' => 'Terlambat',
            'on_time' => 'Tepat waktu',
            'within_sla' => 'Dalam batas',
            default => 'Tidak berlaku',
        };
    }
}
