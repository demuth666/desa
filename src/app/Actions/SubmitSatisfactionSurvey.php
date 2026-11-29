<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SubmitSatisfactionSurvey
{
    /**
     * Store one survey for a completed request owned by the resident.
     *
     * The request row is locked and re-checked inside the transaction so two
     * open tabs cannot submit the same survey twice. Returns null when the
     * request is no longer surveyable.
     */
    public function handle(
        ServiceRequest $serviceRequest,
        User $resident,
        int $speed,
        int $friendliness,
        int $clarity,
        ?string $comment = null,
    ): ?SatisfactionSurvey {
        return DB::transaction(function () use ($serviceRequest, $resident, $speed, $friendliness, $clarity, $comment): ?SatisfactionSurvey {
            $locked = ServiceRequest::query()
                ->lockForUpdate()
                ->find($serviceRequest->getKey());

            if ($locked === null || ! $locked->isSurveyableBy($resident)) {
                return null;
            }

            $comment = $comment === null ? null : trim($comment);

            return $locked->satisfactionSurvey()->create([
                'user_id' => $resident->getKey(),
                'rating_kecepatan' => $speed,
                'rating_keramahan' => $friendliness,
                'rating_kejelasan' => $clarity,
                'komentar' => $comment === '' ? null : $comment,
            ]);
        });
    }
}
