<?php

declare(strict_types=1);

namespace App\Exports;

use App\Services\Import\ServiceRequestImportColumns;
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
        return ServiceRequestImportColumns::ALL;
    }
}
