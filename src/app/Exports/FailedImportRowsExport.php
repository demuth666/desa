<?php

declare(strict_types=1);

namespace App\Exports;

use App\Services\Import\ImportRow;
use App\Services\Import\ServiceRequestImportColumns;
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
        return array_map(static function (ImportRow $row): array {
            $values = array_map(
                static fn (string $column): string => $row->raw[$column] ?? '',
                ServiceRequestImportColumns::ALL,
            );

            return [
                $row->line,
                ...$values,
                implode(' ', $row->failureReasons()),
            ];
        }, $this->rows);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['baris', ...ServiceRequestImportColumns::ALL, 'alasan'];
    }
}
