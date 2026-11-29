<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ServiceRequestRules;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreateServiceRequest
{
    private const MAX_NUMBER_ATTEMPTS = 3;

    /**
     * Create a service request and write its initial status log.
     *
     * The request number follows SD-YYYYMMDD-0001 and is sequential per
     * received date. due_at is snapshotted from the letter type SLA at
     * creation time, so later SLA changes never affect existing requests.
     */
    public function handle(
        LetterType $letterType,
        User $actor,
        string $namaPemohon,
        string $nikPemohon,
        RequestSource $sumber,
        ?string $noHpPemohon = null,
        ?string $keterangan = null,
        ?User $requester = null,
        ?DateTimeInterface $diterimaAt = null,
    ): ServiceRequest {
        $receivedAt = $diterimaAt === null
            ? CarbonImmutable::now()
            : CarbonImmutable::instance($diterimaAt)->setTimezone(config('app.timezone'));

        $attempt = 0;

        // Two creators can read the same last number before either inserts.
        // The unique constraint is the source of truth; retrying lets the
        // loser allocate the next available number instead of failing.
        do {
            $attempt++;

            try {
                return DB::transaction(function () use (
                    $letterType,
                    $actor,
                    $namaPemohon,
                    $nikPemohon,
                    $sumber,
                    $noHpPemohon,
                    $keterangan,
                    $requester,
                    $receivedAt,
                ): ServiceRequest {
                    $serviceRequest = ServiceRequest::query()->create([
                        'nomor' => $this->nextNumber($receivedAt),
                        'user_id' => $requester?->getKey(),
                        'nama_pemohon' => $namaPemohon,
                        'nik_pemohon' => $nikPemohon,
                        'no_hp_pemohon' => $noHpPemohon,
                        'jenis_surat_id' => $letterType->getKey(),
                        'keterangan' => $keterangan,
                        'status' => RequestStatus::Diterima,
                        'sumber' => $sumber,
                        'diterima_at' => $receivedAt,
                        'due_at' => ServiceRequestRules::dueAt($receivedAt, $letterType),
                    ]);

                    $initialLog = $serviceRequest->statusLogs()->make([
                        'status_dari' => null,
                        'status_ke' => RequestStatus::Diterima,
                        'diubah_oleh' => $actor->getKey(),
                    ]);
                    // The initial log belongs on the timeline at the time the
                    // request was received, including backdated manual/import rows.
                    $initialLog->created_at = $receivedAt;
                    $initialLog->save();

                    return $serviceRequest;
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= self::MAX_NUMBER_ATTEMPTS) {
                    throw $exception;
                }
            }
        } while (true);
    }

    private function nextNumber(CarbonImmutable $receivedAt): string
    {
        $prefix = 'SD-'.$receivedAt->format('Ymd').'-';

        // Soft-deleted requests still hold their number because the database
        // unique constraint includes them, so they must be part of the sequence.
        // Compare the numeric suffix, not the string, so 10000 follows 9999.
        $sequence = ServiceRequest::query()
            ->withTrashed()
            ->where('nomor', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('nomor')
            ->map(fn (string $number): int => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        return ServiceRequestRules::number($receivedAt, $sequence + 1);
    }
}
