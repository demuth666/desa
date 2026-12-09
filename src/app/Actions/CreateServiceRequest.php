<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ProfileDocuments;
use App\Support\ServiceRequestRules;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CreateServiceRequest
{
    private const MAX_NUMBER_ATTEMPTS = 3;

    /**
     * Create a service request and write its initial status log.
     *
     * The request number follows SD-YYYYMMDD-0001 and is sequential per
     * received date. due_at is snapshotted from the letter type SLA at
     * creation time, so later SLA changes never affect existing requests.
     *
     * @param  list<array{nama_dokumen: string, file: UploadedFile}>  $documents
     * @param  list<array{key: string, label: string}>  $profileDocuments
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
        array $documents = [],
        ?string $alamatPemohon = null,
        array $profileDocuments = [],
        ?int $desaId = null,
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
            $storedPaths = [];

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
                    $documents,
                    $alamatPemohon,
                    $profileDocuments,
                    $desaId,
                    &$storedPaths,
                ): ServiceRequest {
                    $resolvedDesaId = $desaId ?? $requester?->desa_id ?? $actor->desa_id;

                    $serviceRequest = ServiceRequest::query()->create([
                        'nomor' => $this->nextNumber($receivedAt),
                        'user_id' => $requester?->getKey(),
                        'desa_id' => $resolvedDesaId,
                        'nama_pemohon' => $namaPemohon,
                        'nik_pemohon' => $nikPemohon,
                        'no_hp_pemohon' => $noHpPemohon,
                        'alamat_pemohon' => $alamatPemohon ?? $requester?->alamat,
                        'jenis_surat_id' => $letterType->getKey(),
                        'bidang' => $letterType->bidang,
                        'keterangan' => $keterangan,
                        'status' => RequestStatus::Diterima,
                        'sumber' => $sumber,
                        'verifikasi_umum_status' => VerificationStatus::Menunggu,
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

                    if ($requester !== null) {
                        foreach ($profileDocuments as $profileDocument) {
                            $snapshot = ProfileDocuments::snapshotToRequest(
                                $requester,
                                $profileDocument['key'],
                                $serviceRequest,
                                $profileDocument['label'],
                            );

                            if ($snapshot !== null) {
                                $storedPaths[] = $snapshot['path'];
                                $serviceRequest->documents()->create($snapshot);
                            }
                        }
                    }

                    foreach ($documents as $document) {
                        $file = $document['file'];
                        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
                        $filename = Str::uuid()->toString().'.'.$extension;
                        $path = $file->storeAs('permohonan/'.$serviceRequest->id, $filename, ProfileDocuments::disk());

                        if ($path === false) {
                            throw new RuntimeException('Berkas persyaratan gagal disimpan.');
                        }

                        $storedPaths[] = $path;

                        $originalName = basename($file->getClientOriginalName());

                        $serviceRequest->documents()->create([
                            'nama_dokumen' => Str::limit($document['nama_dokumen'], 150, ''),
                            'nama_file' => $originalName !== '' ? Str::limit($originalName, 255, '') : $filename,
                            'path' => $path,
                            'mime_type' => $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream',
                            'ukuran_byte' => $file->getSize() ?: 0,
                            'sumber' => 'unggah',
                        ]);
                    }

                    return $serviceRequest;
                });
            } catch (UniqueConstraintViolationException $exception) {
                $this->cleanupStoredFiles($storedPaths);

                if ($attempt >= self::MAX_NUMBER_ATTEMPTS) {
                    throw $exception;
                }
            } catch (Throwable $exception) {
                $this->cleanupStoredFiles($storedPaths);
                throw $exception;
            }
        } while (true);
    }

    /**
     * @param  list<string>  $paths
     */
    private function cleanupStoredFiles(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk(ProfileDocuments::disk())->delete($paths);
        }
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
