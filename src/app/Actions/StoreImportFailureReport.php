<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exports\FailedImportRowsExport;
use App\Models\User;
use App\Services\Import\ImportOutcome;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Build the failed rows report once and cache it behind a short-lived token.
 *
 * The token is scoped to the staff member who ran the import so another user
 * who guesses the URL cannot download the report.
 */
final class StoreImportFailureReport
{
    public function handle(ImportOutcome $outcome, User $actor): string
    {
        $token = Str::random(48);
        $filename = 'laporan-gagal-impor-'.now()->format('Ymd-His').'.csv';
        $contents = Excel::raw(new FailedImportRowsExport($outcome->failures), ExcelWriter::CSV);

        Cache::put(
            'import-failure-report:'.$token,
            [
                'user_id' => $actor->getKey(),
                'filename' => $filename,
                'contents' => $contents,
            ],
            now()->addHours(2),
        );

        return route('impor.failure-report', ['token' => $token]);
    }
}
