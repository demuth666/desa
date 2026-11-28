<?php

declare(strict_types=1);

namespace App\Services\Import;

/**
 * Canonical CSV column contract shared by the template, parser, and reports.
 *
 * Only the two processing timestamps are optional by default. no_hp and
 * keterangan are optional as well because historical files often omit them.
 * catatan is optional except for rejected rows, where the business rules
 * require a reason.
 */
final class ServiceRequestImportColumns
{
    /**
     * @var list<string>
     */
    public const ALL = [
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

    /**
     * @var list<string>
     */
    public const REQUIRED = [
        'nama_pemohon',
        'nik_pemohon',
        'kode_jenis_surat',
        'diterima_at',
        'status',
    ];
}
