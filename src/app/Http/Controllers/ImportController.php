<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ImportServiceRequests;
use App\Actions\StoreImportFailureReport;
use App\Exports\ServiceRequestImportTemplate;
use App\Http\Requests\Import\ConfirmImportRequest;
use App\Http\Requests\Import\PreviewImportRequest;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Import\ImportPreview;
use App\Services\Import\ImportRow;
use App\Services\Import\PrepareServiceRequestImport;
use App\Support\ProfileDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportController extends Controller
{
    private const FAILED_ROWS_PREVIEW_LIMIT = 200;

    /**
     * Show the import steps and the pending file's validation preview.
     */
    public function index(Request $request, PrepareServiceRequestImport $prepare): Response
    {
        Gate::authorize('createManual', ServiceRequest::class);

        $pending = $request->session()->get('import_pending');
        $preview = null;
        $fileError = null;
        $userId = $request->user()?->getKey();

        if (is_array($pending) && ($pending['user_id'] ?? null) === $userId) {
            $path = $pending['path'] ?? null;
            $name = (string) ($pending['name'] ?? '');

            if (! is_string($path) || $path === '' || ! Storage::disk(ProfileDocuments::disk())->exists($path)) {
                $request->session()->forget('import_pending');
                $fileError = 'Berkas unggahan tidak ditemukan. Silakan unggah kembali.';
            } else {
                $preview = $this->prepareFromStorage($prepare, $path, $name);

                if ($preview->hasFileErrors()) {
                    Storage::disk(ProfileDocuments::disk())->delete($path);
                    $request->session()->forget('import_pending');
                    $fileError = implode(' ', $preview->fileErrors);
                    $preview = null;
                }
            }
        }

        $result = $request->session()->get('import_result');

        return Inertia::render('impor/index', [
            'preview' => $preview?->toArray(),
            'result' => is_array($result) ? $result : null,
            'fileError' => $fileError,
            'letterTypes' => LetterType::query()
                ->orderBy('nama')
                ->get(['kode', 'nama'])
                ->map(static fn (LetterType $letterType): array => [
                    'kode' => $letterType->kode,
                    'nama' => $letterType->nama,
                ])
                ->all(),
            'maxRows' => PrepareServiceRequestImport::MAX_ROWS,
        ]);
    }

    /**
     * Download a header-only CSV template with the accepted columns.
     */
    public function template(): BinaryFileResponse
    {
        Gate::authorize('createManual', ServiceRequest::class);

        return Excel::download(
            new ServiceRequestImportTemplate,
            'templat-impor-permohonan.csv',
            ExcelWriter::CSV,
        );
    }

    /**
     * Store the upload and send the operator to the validation preview.
     */
    public function preview(PreviewImportRequest $request): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $this->forgetPending($request);

        $path = $file->storeAs(
            'imports',
            Str::uuid()->toString().'.csv',
            ProfileDocuments::disk(),
        );

        if ($path === false) {
            return to_route('impor.index')
                ->with('error', 'Berkas gagal disimpan. Coba unggah kembali.');
        }

        $request->session()->put('import_pending', [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'user_id' => $request->user()?->getKey(),
        ]);

        return to_route('impor.index');
    }

    /**
     * Re-validate the pending file and insert its valid rows.
     */
    public function store(
        ConfirmImportRequest $request,
        PrepareServiceRequestImport $prepare,
        ImportServiceRequests $import,
        StoreImportFailureReport $storeFailureReport,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $pending = $request->session()->get('import_pending');

        if (
            ! is_array($pending)
            || ($pending['user_id'] ?? null) !== $actor->getKey()
            || ! is_string($pending['path'] ?? null)
            || ! Storage::disk(ProfileDocuments::disk())->exists($pending['path'])
        ) {
            $this->forgetPending($request);

            return to_route('impor.index')
                ->with('error', 'Tidak ada berkas yang siap diimpor. Unggah berkas terlebih dahulu.');
        }

        $path = $pending['path'];
        $preview = $this->prepareFromStorage($prepare, $path, (string) ($pending['name'] ?? ''));

        if ($preview->hasFileErrors()) {
            $this->forgetPending($request);

            return to_route('impor.index')
                ->with('error', implode(' ', $preview->fileErrors));
        }

        $desaId = $request->validated('desa_id');
        $outcome = $import->handle(
            $preview,
            $actor,
            is_numeric($desaId) ? (int) $desaId : null,
        );
        $failureReportUrl = $outcome->failures === []
            ? null
            : $storeFailureReport->handle($outcome, $actor);

        $this->forgetPending($request);

        $failedRows = array_slice($outcome->failures, 0, self::FAILED_ROWS_PREVIEW_LIMIT);

        return to_route('impor.index')->with('import_result', [
            'imported' => $outcome->imported,
            'skipped' => $outcome->skipped,
            'failed' => $outcome->failed,
            'total' => $preview->total(),
            'failed_rows' => array_map(
                static fn (ImportRow $row): array => $row->toArray(),
                $failedRows,
            ),
            'failed_rows_total' => count($outcome->failures),
            'failure_report_url' => $failureReportUrl,
        ]);
    }

    /**
     * Download the failed rows report generated by the last import.
     */
    public function failureReport(Request $request, string $token): HttpResponse
    {
        Gate::authorize('createManual', ServiceRequest::class);

        $report = Cache::get('import-failure-report:'.$token);

        if (
            ! is_array($report)
            || ($report['user_id'] ?? null) !== $request->user()?->getKey()
            || ! is_string($report['contents'] ?? null)
        ) {
            abort(404);
        }

        return response($report['contents'], 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.($report['filename'] ?? 'laporan-gagal-impor.csv').'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function prepareFromStorage(PrepareServiceRequestImport $prepare, string $path, string $name): ImportPreview
    {
        $stream = Storage::disk(ProfileDocuments::disk())->readStream($path);

        if ($stream === null) {
            return new ImportPreview([], ['Berkas tidak dapat dibaca.'], $name);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'simpel-import-');

        if ($tempPath === false) {
            if (is_resource($stream)) {
                fclose($stream);
            }

            return new ImportPreview([], ['Berkas sementara tidak dapat dibuat.'], $name);
        }

        try {
            $tempHandle = fopen($tempPath, 'wb');

            if ($tempHandle === false) {
                return new ImportPreview([], ['Berkas sementara tidak dapat ditulis.'], $name);
            }

            stream_copy_to_stream($stream, $tempHandle);
            fclose($tempHandle);

            return $prepare->handle($tempPath, $name);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }

            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    private function forgetPending(Request $request): void
    {
        $pending = $request->session()->get('import_pending');

        if (is_array($pending) && is_string($pending['path'] ?? null)) {
            Storage::disk(ProfileDocuments::disk())->delete($pending['path']);
        }

        $request->session()->forget('import_pending');
    }
}
