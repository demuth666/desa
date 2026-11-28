<?php

declare(strict_types=1);

namespace App\Exports;

use App\Services\Import\ImportRow;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Downloadable report of rows that were not imported.
 *
 * The original values stay next to the reason so the operator can fix the
 * source file and upload it again.
 */
final class FailedImportRowsExport implements FromArray, WithHeadings
{
    /**
     * @param  list<ImportRow>  $rows
     */
    public function __construct(private readonly array $rows) {}

    /**
     * @return list<array<mixed>>
     */
    public function array(): array
    {
        return array_map(static fn (ImportRow $row): array => [
            $row->line,
            $row->raw['nama_pemohon'] ?? '',
            $row->raw['nik_pemohon'] ?? '',
            $row->raw['no_hp'] ?? '',
            $row->raw['kode_jenis_surat'] ?? '',
            $row->raw['diterima_at'] ?? '',
            $row->raw['status'] ?? '',
            $row->raw['diproses_at'] ?? '',
            $row->raw['selesai_at'] ?? '',
            $row->raw['keterangan'] ?? '',
            $row->raw['catatan'] ?? '',
            implode(' ', $row->failureReasons()),
        ], $this->rows);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'baris',
            'nama_pemohon',
            'nik_pemohon',
            'no_hp',
            'kode_jenis_surat',
            'diterima_at',
            'status',
            'diproses_at',
            'selesai_at',
            'keterangan',
            'catatan',
            'alasan',
        ];
    }
}
