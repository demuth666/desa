<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    /**
     * Staff may browse every request; residents only use their own list.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(
            UserRole::Admin,
            UserRole::PerangkatDesa,
            UserRole::KepalaDesa,
        );
    }

    /**
     * Residents may browse the list of their own requests.
     */
    public function viewOwn(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Warga);
    }

    /**
     * Staff may read every request, residents only their own.
     */
    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->hasAnyRole(UserRole::Admin, UserRole::PerangkatDesa, UserRole::KepalaDesa)) {
            return true;
        }

        return $user->hasAnyRole(UserRole::Warga)
            && $serviceRequest->user_id === $user->id;
    }

    /**
     * Residents may submit a request for themselves.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Warga);
    }

    /**
     * Staff may record a request for a resident who comes in person.
     */
    public function createManual(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::PerangkatDesa);
    }

    /**
     * PRD 4.5: only admin and village staff may see the full NIK on the detail page.
     */
    public function viewFullNik(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::PerangkatDesa);
    }

    /**
     * Only admin and village staff may move a request through its statuses.
     */
    public function updateStatus(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::PerangkatDesa)
            && ! $serviceRequest->status->isFinal();
    }

    /**
     * A resident may cancel their own received request; staff may cancel any received request.
     */
    public function cancel(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($serviceRequest->status !== RequestStatus::Diterima) {
            return false;
        }

        if ($user->hasAnyRole(UserRole::Warga)) {
            return $serviceRequest->user_id === $user->id;
        }

        return $user->hasAnyRole(UserRole::Admin, UserRole::PerangkatDesa);
    }

    /**
     * A resident may submit a survey for their completed request. The
     * once-only rule is enforced by the action and the unique index so a
     * repeat submission can return a readable message instead of a 403.
     */
    public function submitSurvey(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAnyRole(UserRole::Warga)
            && $serviceRequest->user_id === $user->id
            && $serviceRequest->status === RequestStatus::Selesai;
    }

    /**
     * Only the owning resident may rate a completed request, and only once.
     */
    public function fillSurvey(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAnyRole(UserRole::Warga)
            && $serviceRequest->isSurveyableBy($user);
    }
}
