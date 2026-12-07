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
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TransitionServiceRequest
{
    /**
     * Move a request through the allowed status transitions.
     *
     * The row is locked and the current status is re-checked inside the
     * transaction so a page left open elsewhere cannot force an illegal or
     * duplicate transition. Every successful change writes one status log.
     *
     * @param  list<int>  $revisionDocumentIds
     *
     * @throws InvalidStatusTransition
     */
    public function handle(
        ServiceRequest $serviceRequest,
        User $actor,
        RequestStatus $target,
        ?string $note = null,
        array $revisionDocumentIds = [],
    ): ServiceRequest {
        $note = $this->normalizeNote($note);

        return DB::transaction(function () use ($serviceRequest, $actor, $target, $note, $revisionDocumentIds): ServiceRequest {
            $locked = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->getKey());

            $previousStatus = $locked->status;

            if (! $previousStatus->canTransitionTo($target)) {
                throw InvalidStatusTransition::between($previousStatus, $target);
            }

            if ($target === RequestStatus::Ditolak && $note === null) {
                throw InvalidStatusTransition::noteRequired();
            }

            if ($target === RequestStatus::PerluRevisi && $note === null) {
                throw InvalidStatusTransition::revisionNoteRequired();
            }

            $now = CarbonImmutable::now();
            $attributes = ['status' => $target];

            // Taking a request into processing makes the acting officer its
            // responsible officer unless another officer already claimed it.
            if ($target === RequestStatus::Diproses) {
                $attributes['diproses_at'] = $now;

                if ($locked->petugas_id === null) {
                    $attributes['petugas_id'] = $actor->getKey();
                }

                if ($locked->verifikasi_umum_status === null || $locked->verifikasi_umum_status === VerificationStatus::Menunggu) {
                    $attributes['verifikasi_umum_status'] = VerificationStatus::Disetujui;
                    $attributes['diverifikasi_umum_oleh'] = $actor->getKey();
                    $attributes['diverifikasi_umum_at'] = $now;
                }
            }

            if ($target === RequestStatus::PerluRevisi) {
                $attributes['verifikasi_umum_status'] = VerificationStatus::PerluRevisi;
                $attributes['verifikasi_umum_catatan'] = $note;
                $attributes['diverifikasi_umum_oleh'] = $actor->getKey();
                $attributes['diverifikasi_umum_at'] = $now;
            }

            if ($target === RequestStatus::Selesai) {
                $attributes['selesai_at'] = $now;
            }

            if ($note !== null) {
                $attributes['catatan'] = $note;
            }

            $locked->update($attributes);

            if ($target === RequestStatus::PerluRevisi) {
                $locked->documents()->update(['perlu_revisi' => false, 'catatan_revisi' => null]);

                if ($revisionDocumentIds !== []) {
                    RequestDocument::query()
                        ->where('permohonan_id', $locked->getKey())
                        ->whereIn('id', $revisionDocumentIds)
                        ->update([
                            'perlu_revisi' => true,
                            'catatan_revisi' => 'Perlu diperbaiki sesuai catatan petugas.',
                        ]);
                }

                $locked->messages()->create([
                    'user_id' => $actor->getKey(),
                    'tipe' => RequestMessageType::RevisiDiminta,
                    'pesan' => $note,
                ]);
            }

            $locked->statusLogs()->create([
                'status_dari' => $previousStatus,
                'status_ke' => $target,
                'diubah_oleh' => $actor->getKey(),
                'catatan' => $note,
            ]);

            return $locked;
        });
    }

    private function normalizeNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $note = trim($note);

        return $note === '' ? null : $note;
    }
}
