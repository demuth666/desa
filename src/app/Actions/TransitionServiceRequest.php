<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TransitionServiceRequest
{
    /**
     * Move a request through the transitions allowed by PRD 4.3.
     *
     * The row is locked and the current status is re-checked inside the
     * transaction so a page left open elsewhere cannot force an illegal or
     * duplicate transition. Every successful change writes one status log.
     *
     * @throws InvalidStatusTransition
     */
    public function handle(
        ServiceRequest $serviceRequest,
        User $actor,
        RequestStatus $target,
        ?string $note = null,
    ): ServiceRequest {
        $note = $this->normalizeNote($note);

        return DB::transaction(function () use ($serviceRequest, $actor, $target, $note): ServiceRequest {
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

            $attributes = ['status' => $target];

            // Taking a request into processing makes the acting officer its
            // responsible officer unless another officer already claimed it.
            if ($target === RequestStatus::Diproses) {
                $attributes['diproses_at'] = CarbonImmutable::now();

                if ($locked->petugas_id === null) {
                    $attributes['petugas_id'] = $actor->getKey();
                }
            }

            if ($target === RequestStatus::Selesai) {
                $attributes['selesai_at'] = CarbonImmutable::now();
            }

            if ($note !== null) {
                $attributes['catatan'] = $note;
            }

            $locked->update($attributes);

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
