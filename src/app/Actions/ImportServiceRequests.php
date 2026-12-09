<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Import\ImportOutcome;
use App\Services\Import\ImportPreview;
use App\Services\Import\ImportRow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Insert the valid rows of a prepared import.
 *
 * Rows are written in batches inside a transaction. A batch that fails is
 * rolled back and reported as failed, while earlier batches stay committed,
 * so one bad row never discards the whole file.
 */
final class ImportServiceRequests
{
    private const BATCH_SIZE = 100;

    public function __construct(private readonly CreateServiceRequest $createServiceRequest) {}

    public function handle(ImportPreview $preview, User $actor, ?int $desaId = null): ImportOutcome
    {
        $resolvedDesaId = $actor->isVillageScoped() ? $actor->desa_id : $desaId;
        $importable = $preview->validRows();
        $residents = $this->residentsFor($importable, $resolvedDesaId);

        // Snapshot the preview's decisions before the batches run. A storage
        // failure turns a valid row into an invalid one, so reading the
        // preview afterwards would count the same row twice.
        $invalid = $preview->invalidRows();
        $duplicates = $preview->duplicateRows();

        $imported = 0;
        $unexpectedFailures = [];

        foreach (array_chunk($importable, self::BATCH_SIZE) as $batch) {
            try {
                DB::transaction(function () use ($batch, $actor, $residents, $resolvedDesaId): void {
                    foreach ($batch as $row) {
                        $this->importRow($row, $actor, $residents->get($row->nikPemohon), $resolvedDesaId);
                    }
                });

                $imported += count($batch);
            } catch (Throwable $exception) {
                report($exception);

                foreach ($batch as $row) {
                    $row->addError('Baris gagal disimpan karena kesalahan pada server. Coba lagi atau hubungi admin.');
                    $unexpectedFailures[] = $row;
                }
            }
        }

        $failures = [...$invalid, ...$duplicates, ...$unexpectedFailures];
        usort($failures, static fn (ImportRow $left, ImportRow $right): int => $left->line <=> $right->line);

        return new ImportOutcome(
            imported: $imported,
            skipped: count($duplicates),
            failed: count($invalid) + count($unexpectedFailures),
            failures: array_values($failures),
        );
    }

    private function importRow(ImportRow $row, User $actor, ?User $resident, ?int $desaId): void
    {
        if ($row->letterType === null || $row->status === null || $row->diterimaAt === null || $row->namaPemohon === null || $row->nikPemohon === null) {
            throw new RuntimeException('Baris impor tidak lengkap.');
        }

        $serviceRequest = $this->createServiceRequest->handle(
            letterType: $row->letterType,
            actor: $actor,
            namaPemohon: $row->namaPemohon,
            nikPemohon: $row->nikPemohon,
            sumber: RequestSource::Import,
            noHpPemohon: $row->noHpPemohon,
            keterangan: $row->keterangan,
            requester: $resident,
            diterimaAt: $row->diterimaAt,
            desaId: $desaId ?? $resident?->desa_id,
        );

        $this->applyImportedStatus($serviceRequest, $row, $actor);
    }

    private function applyImportedStatus(ServiceRequest $serviceRequest, ImportRow $row, User $actor): void
    {
        $status = $row->status;
        $diterimaAt = $row->diterimaAt;
        $diprosesAt = $row->diprosesAt;
        $selesaiAt = $row->selesaiAt;

        if ($status === null || $diterimaAt === null) {
            throw new RuntimeException('Baris impor tidak lengkap.');
        }

        if ($status === RequestStatus::Selesai && $selesaiAt === null) {
            throw new RuntimeException('Status selesai membutuhkan waktu selesai.');
        }

        $attributes = [];

        if ($row->catatan !== null) {
            $attributes['catatan'] = $row->catatan;
        }

        if ($status === RequestStatus::Selesai) {
            // The business flow always passes through "diproses". Historical
            // data may omit it, so use the received time as the safest point
            // that keeps the timeline chronological.
            $diprosesAt ??= $diterimaAt;

            $attributes['status'] = $status;
            $attributes['diproses_at'] = $diprosesAt;
            $attributes['selesai_at'] = $selesaiAt;
        } elseif ($status === RequestStatus::Diproses) {
            $attributes['status'] = $status;
            $attributes['diproses_at'] = $diprosesAt;
        } elseif ($status === RequestStatus::Ditolak) {
            $attributes['status'] = $status;

            if ($diprosesAt !== null) {
                $attributes['diproses_at'] = $diprosesAt;
            }
        } elseif ($status === RequestStatus::Dibatalkan) {
            $attributes['status'] = $status;
        }

        if ($attributes !== []) {
            $serviceRequest->update($attributes);
        }

        /** @var list<array{status_dari: RequestStatus, status_ke: RequestStatus, catatan: ?string, created_at: CarbonImmutable}> $logs */
        $logs = [];

        if ($diprosesAt !== null) {
            $logs[] = [
                'status_dari' => RequestStatus::Diterima,
                'status_ke' => RequestStatus::Diproses,
                'catatan' => null,
                'created_at' => $diprosesAt,
            ];
        }

        if ($status === RequestStatus::Selesai && $selesaiAt !== null) {
            $logs[] = [
                'status_dari' => RequestStatus::Diproses,
                'status_ke' => RequestStatus::Selesai,
                'catatan' => null,
                'created_at' => $selesaiAt,
            ];
        }

        if ($status === RequestStatus::Ditolak) {
            $logs[] = [
                'status_dari' => $diprosesAt !== null ? RequestStatus::Diproses : RequestStatus::Diterima,
                'status_ke' => RequestStatus::Ditolak,
                'catatan' => $row->catatan,
                'created_at' => $diprosesAt ?? $diterimaAt,
            ];
        }

        if ($status === RequestStatus::Dibatalkan) {
            $logs[] = [
                'status_dari' => RequestStatus::Diterima,
                'status_ke' => RequestStatus::Dibatalkan,
                'catatan' => $row->catatan,
                'created_at' => $diterimaAt,
            ];
        }

        foreach ($logs as $log) {
            $entry = $serviceRequest->statusLogs()->make([
                'status_dari' => $log['status_dari'],
                'status_ke' => $log['status_ke'],
                'diubah_oleh' => $actor->getKey(),
                'catatan' => $log['catatan'],
            ]);
            $entry->created_at = $log['created_at'];
            $entry->save();
        }
    }

    /**
     * @param  list<ImportRow>  $rows
     * @return Collection<string, User>
     */
    private function residentsFor(array $rows, ?int $desaId = null): Collection
    {
        $niks = [];

        foreach ($rows as $row) {
            if ($row->nikPemohon !== null) {
                $niks[$row->nikPemohon] = true;
            }
        }

        if ($niks === []) {
            return collect();
        }

        return User::query()
            ->where('role', UserRole::Warga->value)
            ->whereIn('nik', array_keys($niks))
            ->when(
                $desaId !== null,
                fn ($query) => $query->where('desa_id', $desaId),
            )
            ->get()
            ->keyBy('nik');
    }
}
