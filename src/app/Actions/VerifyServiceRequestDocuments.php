<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestMessageType;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class VerifyServiceRequestDocuments
{
    public function __construct(private readonly TransitionServiceRequest $transitionServiceRequest) {}

    /**
     * Verify applicant documents as Bidang Umum, either approving them
     * (optionally forwarding the request to Diproses) or requesting revision.
     *
     * @param  list<int>  $revisionDocumentIds
     *
     * @throws InvalidStatusTransition
     */
    public function handle(
        ServiceRequest $serviceRequest,
        User $actor,
        string $decision,
        ?string $note = null,
        bool $advanceToProcessing = true,
        array $revisionDocumentIds = [],
    ): ServiceRequest {
        $normalizedNote = $note !== null && trim($note) !== '' ? trim($note) : null;

        if ($decision === 'revise') {
            return $this->transitionServiceRequest->handle(
                serviceRequest: $serviceRequest,
                actor: $actor,
                target: RequestStatus::PerluRevisi,
                note: $normalizedNote,
                revisionDocumentIds: $revisionDocumentIds,
            );
        }

        return DB::transaction(function () use ($serviceRequest, $actor, $normalizedNote, $advanceToProcessing): ServiceRequest {
            $locked = ServiceRequest::query()
                ->lockForUpdate()
                ->findOrFail($serviceRequest->getKey());

            if ($locked->status->isFinal()) {
                throw InvalidStatusTransition::between($locked->status, RequestStatus::Diproses);
            }

            $now = CarbonImmutable::now();

            $locked->update([
                'verifikasi_umum_status' => VerificationStatus::Disetujui,
                'verifikasi_umum_catatan' => $normalizedNote,
                'diverifikasi_umum_oleh' => $actor->getKey(),
                'diverifikasi_umum_at' => $now,
            ]);

            $locked->documents()->update([
                'perlu_revisi' => false,
                'catatan_revisi' => null,
            ]);

            $locked->messages()->create([
                'user_id' => $actor->getKey(),
                'tipe' => RequestMessageType::Verifikasi,
                'pesan' => $normalizedNote ?? 'Dokumen persyaratan telah diverifikasi oleh Bidang Umum dan dinyatakan sesuai.',
            ]);

            if ($advanceToProcessing && in_array($locked->status, [RequestStatus::Diterima, RequestStatus::PerluRevisi], true)) {
                return $this->transitionServiceRequest->handle(
                    serviceRequest: $locked,
                    actor: $actor,
                    target: RequestStatus::Diproses,
                    note: $normalizedNote ?? 'Dokumen terverifikasi Bidang Umum, diteruskan ke bidang terkait.',
                );
            }

            return $locked->refresh();
        });
    }
}
