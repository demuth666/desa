<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Header-only CSV template for historical service request imports.
 *
 * The "catatan" column is optional for most statuses, but is required by the
 * business rules when a row is rejected, because a rejection always needs a
 * reason.
 */
final class ServiceRequestImportTemplate implements FromArray, WithHeadings
{
    /**
     * @return list<array<mixed>>
     */
    public function array(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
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
        ];
    }
}
