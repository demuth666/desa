<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestMessageType;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\RequestDocument;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\ProfileDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ResubmitRevisedServiceRequest
{
    /**
     * Resubmit a request that was returned for revision after updating profile or documents.
     *
     * @param  array<int, UploadedFile>  $replacementFiles  Keyed by RequestDocument ID
     */
    public function handle(
        ServiceRequest $serviceRequest,
        User $resident,
        array $replacementFiles = [],
        ?string $message = null,
    ): ServiceRequest {
        $normalizedMessage = $message !== null && trim($message) !== '' ? trim($message) : null;
        $newStoredPaths = [];
        $oldPathsToDelete = [];

        try {
            $updated = DB::transaction(function () use (
                $serviceRequest,
                $resident,
                $replacementFiles,
                $normalizedMessage,
                &$newStoredPaths,
                &$oldPathsToDelete,
            ): ServiceRequest {
                $locked = ServiceRequest::query()
                    ->lockForUpdate()
                    ->findOrFail($serviceRequest->getKey());

                if ($locked->status !== RequestStatus::PerluRevisi) {
                    throw InvalidStatusTransition::between($locked->status, RequestStatus::Diterima);
                }

                $previousStatus = $locked->status;

                // Sync applicant identity fields from the latest profile.
                $locked->update([
                    'nama_pemohon' => $resident->name,
                    'nik_pemohon' => (string) ($resident->nik ?: $locked->nik_pemohon),
                    'no_hp_pemohon' => $resident->no_hp,
                    'alamat_pemohon' => $resident->alamat,
                    'status' => RequestStatus::Diterima,
                    'verifikasi_umum_status' => VerificationStatus::Menunggu,
                ]);

                $existingDocuments = $locked->documents()->get()->keyBy('id');

                foreach ($replacementFiles as $documentId => $file) {
                    /** @var RequestDocument|null $doc */
                    $doc = $existingDocuments->get($documentId);

                    if ($doc === null || ! $file instanceof UploadedFile) {
                        continue;
                    }

                    $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
                    $filename = Str::uuid()->toString().'.'.$extension;
                    $path = $file->storeAs('permohonan/'.$locked->id, $filename, ProfileDocuments::disk());

                    if ($path === false) {
                        throw new RuntimeException('Berkas revisi gagal disimpan.');
                    }

                    $newStoredPaths[] = $path;
                    $oldPathsToDelete[] = $doc->path;

                    $originalName = basename($file->getClientOriginalName());

                    $doc->update([
                        'nama_file' => $originalName !== '' ? Str::limit($originalName, 255, '') : $filename,
                        'path' => $path,
                        'mime_type' => $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream',
                        'ukuran_byte' => $file->getSize() ?: 0,
                        'sumber' => 'unggah',
                        'perlu_revisi' => false,
                        'catatan_revisi' => null,
                    ]);
                }

                // Refresh any profile-sourced documents that were not manually replaced above.
                foreach ($existingDocuments as $doc) {
                    if (isset($replacementFiles[$doc->id])) {
                        continue;
                    }

                    if ($doc->sumber !== 'profil') {
                        if ($doc->perlu_revisi) {
                            $doc->update(['perlu_revisi' => false, 'catatan_revisi' => null]);
                        }

                        continue;
                    }

                    $profileKey = $this->guessProfileKey($doc->nama_dokumen);

                    if ($profileKey === null) {
                        continue;
                    }

                    $snapshot = ProfileDocuments::snapshotToRequest($resident, $profileKey, $locked, $doc->nama_dokumen);

                    if ($snapshot !== null) {
                        $newStoredPaths[] = $snapshot['path'];
                        $oldPathsToDelete[] = $doc->path;

                        $doc->update([
                            'nama_file' => $snapshot['nama_file'],
                            'path' => $snapshot['path'],
                            'mime_type' => $snapshot['mime_type'],
                            'ukuran_byte' => $snapshot['ukuran_byte'],
                            'perlu_revisi' => false,
                            'catatan_revisi' => null,
                        ]);
                    }
                }

                $logNote = $normalizedMessage ?? 'Pemohon memperbarui data/dokumen dan mengirim ulang permohonan.';

                $locked->statusLogs()->create([
                    'status_dari' => $previousStatus,
                    'status_ke' => RequestStatus::Diterima,
                    'diubah_oleh' => $resident->getKey(),
                    'catatan' => $logNote,
                ]);

                $locked->messages()->create([
                    'user_id' => $resident->getKey(),
                    'tipe' => RequestMessageType::RevisiDikirim,
                    'pesan' => $logNote,
                ]);

                return $locked;
            });

            if ($oldPathsToDelete !== []) {
                Storage::disk(ProfileDocuments::disk())->delete(array_unique($oldPathsToDelete));
            }

            return $updated;
        } catch (Throwable $exception) {
            if ($newStoredPaths !== []) {
                Storage::disk(ProfileDocuments::disk())->delete($newStoredPaths);
            }

            throw $exception;
        }
    }

    private function guessProfileKey(string $label): ?string
    {
        if (preg_match('/ktp/i', $label) === 1) {
            return 'foto_ktp';
        }

        if (preg_match('/biru/i', $label) === 1) {
            return 'pas_foto_biru';
        }

        if (preg_match('/merah/i', $label) === 1) {
            return 'pas_foto_merah';
        }

        if (preg_match('/npwp/i', $label) === 1) {
            return 'foto_npwp';
        }

        if (preg_match('/ijazah|pendidikan/i', $label) === 1) {
            return 'dokumen_pendidikan';
        }

        return null;
    }
}
