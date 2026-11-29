<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SubmitSatisfactionSurvey;
use App\Http\Requests\ServiceRequest\StoreSatisfactionSurveyRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class SatisfactionSurveyController extends Controller
{
    /**
     * Store the resident satisfaction survey for a completed request.
     */
    public function store(
        StoreSatisfactionSurveyRequest $request,
        ServiceRequest $serviceRequest,
        SubmitSatisfactionSurvey $submitSatisfactionSurvey,
    ): RedirectResponse {
        $data = $request->validated();

        /** @var User $resident */
        $resident = $request->user();

        $survey = $submitSatisfactionSurvey->handle(
            serviceRequest: $serviceRequest,
            resident: $resident,
            speed: (int) $data['rating_kecepatan'],
            friendliness: (int) $data['rating_keramahan'],
            clarity: (int) $data['rating_kejelasan'],
            comment: $data['komentar'] ?? null,
        );

        if ($survey === null) {
            return to_route('permohonan-saya.show', $serviceRequest)
                ->with('error', 'Survei untuk permohonan ini sudah diisi.');
        }

        return to_route('permohonan-saya.show', $serviceRequest)
            ->with('success', 'Terima kasih. Penilaian Anda sudah tersimpan.');
    }
}
