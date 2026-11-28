<?php

declare(strict_types=1);

use App\Actions\CancelServiceRequest;
use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;

it('cancels a received request and writes one status log', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'status' => RequestStatus::Diterima,
    ]);

    $cancelled = app(CancelServiceRequest::class)->handle($serviceRequest, $resident);

    expect($cancelled)->not->toBeNull()
        ->and($cancelled?->status)->toBe(RequestStatus::Dibatalkan)
        ->and($serviceRequest->fresh()->status)->toBe(RequestStatus::Dibatalkan);

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Dibatalkan)
        ->and($log->diubah_oleh)->toBe($resident->id);
});

it('refuses to cancel when the request was already moved on', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'status' => RequestStatus::Diterima,
    ]);

    // Simulate an officer processing the request after the resident opened the page.
    $serviceRequest->update([
        'status' => RequestStatus::Diproses,
        'diproses_at' => now(),
    ]);

    $result = app(CancelServiceRequest::class)->handle($serviceRequest, $resident);

    expect($result)->toBeNull()
        ->and($serviceRequest->fresh()->status)->toBe(RequestStatus::Diproses)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
});

it('does not write a second log when a cancelled request is cancelled again', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'status' => RequestStatus::Diterima,
    ]);

    app(CancelServiceRequest::class)->handle($serviceRequest, $resident);
    $result = app(CancelServiceRequest::class)->handle($serviceRequest->fresh(), $resident);

    expect($result)->toBeNull()
        ->and($serviceRequest->statusLogs()->count())->toBe(1);
});
