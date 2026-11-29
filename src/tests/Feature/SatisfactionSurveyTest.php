<?php

declare(strict_types=1);

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the survey invitation on a completed request owned by the resident', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/show', false)
            ->where('request.can_fill_survey', true)
            ->where('request.survey', null)
        );
});

it('marks only finished requests without a survey as surveyable in the resident list', function (): void {
    $resident = User::factory()->warga()->create();

    $surveyable = ServiceRequest::factory()->forUser($resident)->selesai()->create([
        'diterima_at' => '2026-03-03 09:00:00',
    ]);

    $answered = ServiceRequest::factory()->forUser($resident)->selesai()->create([
        'diterima_at' => '2026-03-02 09:00:00',
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $answered->id,
        'user_id' => $resident->id,
    ]);

    $inProgress = ServiceRequest::factory()->forUser($resident)->diproses()->create([
        'diterima_at' => '2026-03-01 09:00:00',
    ]);

    $this->actingAs($resident)
        ->get(route('permohonan-saya.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/index', false)
            ->where('requests.data.0.id', $surveyable->id)
            ->where('requests.data.0.can_fill_survey', true)
            ->where('requests.data.1.id', $answered->id)
            ->where('requests.data.1.can_fill_survey', false)
            ->where('requests.data.2.id', $inProgress->id)
            ->where('requests.data.2.can_fill_survey', false)
        );
});

it('stores the resident survey with three ratings, a comment, and the average score', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 4,
            'rating_kejelasan' => 4,
            'komentar' => '  Pelayanan cepat dan ramah.  ',
        ])
        ->assertRedirect(route('permohonan-saya.show', $serviceRequest))
        ->assertSessionHas('success', 'Terima kasih. Penilaian Anda sudah tersimpan.');

    $survey = SatisfactionSurvey::query()->sole();

    expect($survey->permohonan_id)->toBe($serviceRequest->id)
        ->and($survey->user_id)->toBe($resident->id)
        ->and($survey->rating_kecepatan)->toBe(5)
        ->and($survey->rating_keramahan)->toBe(4)
        ->and($survey->rating_kejelasan)->toBe(4)
        ->and((float) $survey->skor_rata)->toBe(4.33)
        ->and($survey->komentar)->toBe('Pelayanan cepat dan ramah.');
});

it('accepts a survey without a comment', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 5,
            'rating_kejelasan' => 5,
        ])
        ->assertRedirect(route('permohonan-saya.show', $serviceRequest));

    $survey = SatisfactionSurvey::query()->sole();

    expect((float) $survey->skor_rata)->toBe(5.0)
        ->and($survey->komentar)->toBeNull();
});

it('shows the submitted survey instead of the invitation', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $serviceRequest->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 5,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 3,
        'skor_rata' => 4.00,
        'komentar' => 'Pelayanan sudah baik.',
    ]);

    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('request.can_fill_survey', false)
            ->where('request.survey.rating_kecepatan', 5)
            ->where('request.survey.rating_keramahan', 4)
            ->where('request.survey.rating_kejelasan', 3)
            ->where('request.survey.skor_rata', 4)
            ->where('request.survey.komentar', 'Pelayanan sudah baik.')
        );
});

it('rejects a second survey for the same request', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $serviceRequest->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 4,
    ]);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 5,
            'rating_kejelasan' => 5,
        ])
        ->assertRedirect(route('permohonan-saya.show', $serviceRequest))
        ->assertSessionHas('error', 'Survei untuk permohonan ini sudah diisi.');

    expect(SatisfactionSurvey::query()->count())->toBe(1);
});

it('rejects surveys from residents who do not own the request', function (): void {
    $owner = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($owner)->selesai()->create();

    $this->actingAs($otherResident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 5,
            'rating_kejelasan' => 5,
        ])
        ->assertForbidden();

    expect(SatisfactionSurvey::query()->count())->toBe(0);
});

it('rejects surveys before the request is finished', function (RequestStatus $status): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create(['status' => $status]);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 5,
            'rating_kejelasan' => 5,
        ])
        ->assertForbidden();

    expect(SatisfactionSurvey::query()->count())->toBe(0);
})->with([
    'diterima' => [RequestStatus::Diterima],
    'diproses' => [RequestStatus::Diproses],
    'ditolak' => [RequestStatus::Ditolak],
    'dibatalkan' => [RequestStatus::Dibatalkan],
]);

it('validates the three ratings and the comment', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [])
        ->assertSessionHasErrors(['rating_kecepatan', 'rating_keramahan', 'rating_kejelasan']);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 0,
            'rating_keramahan' => 6,
            'rating_kejelasan' => 'tidak valid',
        ])
        ->assertSessionHasErrors(['rating_kecepatan', 'rating_keramahan', 'rating_kejelasan']);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 5,
            'rating_kejelasan' => 5,
            'komentar' => str_repeat('a', 1001),
        ])
        ->assertSessionHasErrors('komentar');

    expect(SatisfactionSurvey::query()->count())->toBe(0);
});

it('does not let staff submit surveys', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $serviceRequest = ServiceRequest::factory()->selesai()->create();

    $this->actingAs($user)
        ->post(route('permohonan-saya.survey.store', $serviceRequest), [
            'rating_kecepatan' => 5,
            'rating_keramahan' => 5,
            'rating_kejelasan' => 5,
        ])
        ->assertForbidden();

    expect(SatisfactionSurvey::query()->count())->toBe(0);
})->with([
    'admin' => [UserRole::Admin],
    'perangkat desa' => [UserRole::PerangkatDesa],
    'kepala desa' => [UserRole::KepalaDesa],
]);
