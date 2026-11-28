<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelServiceRequest
{
    /**
     * Cancel a received request and write the matching status log.
     *
     * Returns null when the request is no longer received, so a request that
     * was processed after the page loaded cannot be cancelled by mistake.
     */
    public function handle(ServiceRequest $serviceRequest, User $actor): ?ServiceRequest
    {
        return DB::transaction(function () use ($serviceRequest, $actor): ?ServiceRequest {
            $locked = ServiceRequest::query()
                ->lockForUpdate()
                ->find($serviceRequest->getKey());

            if ($locked === null || $locked->status !== RequestStatus::Diterima) {
                return null;
            }

            $previousStatus = $locked->status;

            $locked->update(['status' => RequestStatus::Dibatalkan]);

            $locked->statusLogs()->create([
                'status_dari' => $previousStatus,
                'status_ke' => RequestStatus::Dibatalkan,
                'diubah_oleh' => $actor->getKey(),
            ]);

            return $locked;
        });
    }
}
