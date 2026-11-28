<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CancelServiceRequest
{
    public function __construct(private readonly TransitionServiceRequest $transitionServiceRequest) {}

    /**
     * Cancel a received request through the shared transition service.
     *
     * Returns null when the request is no longer received, so a request that
     * was processed after the page loaded cannot be cancelled by mistake.
     */
    public function handle(ServiceRequest $serviceRequest, User $actor): ?ServiceRequest
    {
        try {
            return $this->transitionServiceRequest->handle(
                serviceRequest: $serviceRequest,
                actor: $actor,
                target: RequestStatus::Dibatalkan,
            );
        } catch (InvalidStatusTransition|ModelNotFoundException) {
            return null;
        }
    }
}
