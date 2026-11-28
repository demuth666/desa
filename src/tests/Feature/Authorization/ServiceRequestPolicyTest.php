<?php

declare(strict_types=1);

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('lets only staff browse all requests', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('viewAny', ServiceRequest::class))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, true],
    'kepala desa' => [UserRole::KepalaDesa, true],
    'warga' => [UserRole::Warga, false],
]);

it('lets only residents browse their own request list', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('viewOwn', ServiceRequest::class))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, false],
    'perangkat desa' => [UserRole::PerangkatDesa, false],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, true],
]);

it('lets staff read any request', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $serviceRequest = ServiceRequest::factory()->create();

    expect(Gate::forUser($user)->allows('view', $serviceRequest))->toBeTrue();
})->with([
    'admin' => [UserRole::Admin],
    'perangkat desa' => [UserRole::PerangkatDesa],
    'kepala desa' => [UserRole::KepalaDesa],
]);

it('prevents residents from viewing requests owned by another resident', function (): void {
    $owner = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->for($owner)->create();

    expect(Gate::forUser($owner)->allows('view', $serviceRequest))->toBeTrue()
        ->and(Gate::forUser($otherResident)->allows('view', $serviceRequest))->toBeFalse();
});

it('prevents residents from viewing requests without an owner account', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->create(['user_id' => null]);

    expect(Gate::forUser($resident)->allows('view', $serviceRequest))->toBeFalse();
});

it('allows only residents to submit their own request', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('create', ServiceRequest::class))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, false],
    'perangkat desa' => [UserRole::PerangkatDesa, false],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, true],
]);

it('allows only admin and village staff to record manual requests', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('createManual', ServiceRequest::class))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, true],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, false],
]);

it('lets only admin and village staff view the full NIK', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('viewFullNik', ServiceRequest::class))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, true],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, false],
]);

it('allows only admin and village staff to change a request status', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);
    $serviceRequest = ServiceRequest::factory()->create();

    expect(Gate::forUser($user)->allows('updateStatus', $serviceRequest))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, true],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, false],
]);

it('does not allow changing a request that has reached a final status', function (RequestStatus $status): void {
    $user = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => $status]);

    expect(Gate::forUser($user)->allows('updateStatus', $serviceRequest))->toBeFalse();
})->with([
    'selesai' => [RequestStatus::Selesai],
    'ditolak' => [RequestStatus::Ditolak],
    'dibatalkan' => [RequestStatus::Dibatalkan],
]);

it('lets residents cancel only their own received request', function (): void {
    $owner = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->for($owner)->create([
        'status' => RequestStatus::Diterima,
    ]);

    expect(Gate::forUser($owner)->allows('cancel', $serviceRequest))->toBeTrue()
        ->and(Gate::forUser($otherResident)->allows('cancel', $serviceRequest))->toBeFalse();
});

it('does not let residents cancel a request that is no longer received', function (RequestStatus $status): void {
    $owner = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->for($owner)->create(['status' => $status]);

    expect(Gate::forUser($owner)->allows('cancel', $serviceRequest))->toBeFalse();
})->with([
    'diproses' => [RequestStatus::Diproses],
    'selesai' => [RequestStatus::Selesai],
    'ditolak' => [RequestStatus::Ditolak],
    'dibatalkan' => [RequestStatus::Dibatalkan],
]);

it('lets staff cancel a received request but not a finished one', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $received = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);
    $finished = ServiceRequest::factory()->create(['status' => RequestStatus::Selesai]);

    expect(Gate::forUser($user)->allows('cancel', $received))->toBeTrue()
        ->and(Gate::forUser($user)->allows('cancel', $finished))->toBeFalse();
})->with([
    'admin' => [UserRole::Admin],
    'perangkat desa' => [UserRole::PerangkatDesa],
]);

it('does not let the head of village cancel requests', function (): void {
    $head = User::factory()->kepalaDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    expect(Gate::forUser($head)->allows('cancel', $serviceRequest))->toBeFalse();
});

it('lets the owning resident survey a completed request once', function (): void {
    $owner = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->for($owner)->selesai()->create();

    expect(Gate::forUser($owner)->allows('fillSurvey', $serviceRequest))->toBeTrue();

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $serviceRequest->id,
        'user_id' => $owner->id,
    ]);

    expect(Gate::forUser($owner)->allows('fillSurvey', $serviceRequest))->toBeFalse();
});

it('prevents surveys from being filled by other residents or before completion', function (): void {
    $owner = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();
    $completed = ServiceRequest::factory()->for($owner)->selesai()->create();
    $inProgress = ServiceRequest::factory()->for($owner)->create(['status' => RequestStatus::Diproses]);

    expect(Gate::forUser($otherResident)->allows('fillSurvey', $completed))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('fillSurvey', $inProgress))->toBeFalse();
});

it('does not let staff fill surveys', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $serviceRequest = ServiceRequest::factory()->selesai()->create();

    expect(Gate::forUser($user)->allows('fillSurvey', $serviceRequest))->toBeFalse();
})->with([
    'admin' => [UserRole::Admin],
    'perangkat desa' => [UserRole::PerangkatDesa],
    'kepala desa' => [UserRole::KepalaDesa],
]);
