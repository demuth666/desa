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
     * Staff may browse requests; residents only use their own list.
     */
    public function viewAny(User $user): bool
    {
        return $user->role->isStaff();
    }

    /**
     * Residents may browse the list of their own requests.
     */
    public function viewOwn(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Warga);
    }

    /**
     * Staff may read requests (Admin Bidang scoped to their division when assigned),
     * while residents may read only their own requests.
     */
    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->hasAnyRole(
            UserRole::PerangkatDesa,
            UserRole::BidangUmum,
            UserRole::KepalaDesa,
        )) {
            return $this->sameVillage($user, $serviceRequest);
        }

        if ($user->role === UserRole::AdminBidang) {
            if (! $this->sameVillage($user, $serviceRequest)) {
                return false;
            }

            return $user->bidang === null
                || $serviceRequest->bidang === null
                || $serviceRequest->bidang === $user->bidang;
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
     * Staff officers may record a request for a resident who comes in person.
     */
    public function createManual(User $user): bool
    {
        return $user->role->isOfficer();
    }

    /**
     * PRD 4.5: only handling staff officers may see the full NIK on the detail page.
     */
    public function viewFullNik(User $user): bool
    {
        return $user->role->isOfficer();
    }

    /**
     * Only handling staff officers may move a request through its statuses.
     */
    public function updateStatus(User $user, ServiceRequest $serviceRequest): bool
    {
        if (! $user->role->isOfficer() || $serviceRequest->status->isFinal()) {
            return false;
        }

        if (! $this->sameVillage($user, $serviceRequest)) {
            return false;
        }

        if ($user->role === UserRole::AdminBidang && $user->bidang !== null && $serviceRequest->bidang !== null) {
            return $serviceRequest->bidang === $user->bidang;
        }

        return true;
    }

    /**
     * Bidang Umum, Admin, and Perangkat Desa verify applicant documents against letter requirements.
     */
    public function verifyDocuments(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAnyRole(UserRole::Admin, UserRole::PerangkatDesa, UserRole::BidangUmum)
            && ! $serviceRequest->status->isFinal()
            && $this->sameVillage($user, $serviceRequest);
    }

    /**
     * Staff officers (for requests they can access) and owning residents may send messages.
     */
    public function sendMessage(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->role === UserRole::Warga) {
            return $serviceRequest->user_id === $user->id && ! $serviceRequest->status->isFinal();
        }

        return $user->role->isOfficer() && $this->view($user, $serviceRequest);
    }

    /**
     * Owning residents may resubmit a request that has been returned for revision.
     */
    public function resubmit(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->hasAnyRole(UserRole::Warga)
            && $serviceRequest->user_id === $user->id
            && $serviceRequest->status === RequestStatus::PerluRevisi;
    }

    /**
     * A resident may cancel their own received request; officers may cancel any received request.
     */
    public function cancel(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($serviceRequest->status !== RequestStatus::Diterima) {
            return false;
        }

        if ($user->hasAnyRole(UserRole::Warga)) {
            return $serviceRequest->user_id === $user->id;
        }

        return $user->role->isOfficer() && $this->view($user, $serviceRequest);
    }

    /**
     * A resident may submit a survey for their completed request.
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

    private function sameVillage(User $user, ServiceRequest $serviceRequest): bool
    {
        if ($user->role === UserRole::Admin || $user->desa_id === null) {
            return true;
        }

        return $serviceRequest->desa_id === $user->desa_id;
    }
}
