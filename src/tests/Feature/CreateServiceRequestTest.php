<?php

declare(strict_types=1);

use App\Actions\CreateServiceRequest;
use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

function createServiceRequestViaAction(
    LetterType $letterType,
    User $actor,
    CarbonInterface $receivedAt,
    RequestSource $source = RequestSource::Warga,
    ?User $requester = null,
): ServiceRequest {
    return app(CreateServiceRequest::class)->handle(
        letterType: $letterType,
        actor: $actor,
        namaPemohon: $requester?->name ?? 'Warga Fiktif',
        nikPemohon: $requester?->nik ?? '3204010101010001',
        sumber: $source,
        requester: $requester,
        diterimaAt: $receivedAt,
    );
}

it('creates a received request with a generated number and due date', function (): void {
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 48]);

    $serviceRequest = app(CreateServiceRequest::class)->handle(
        letterType: $letterType,
        actor: $resident,
        namaPemohon: $resident->name,
        nikPemohon: $resident->nik,
        sumber: RequestSource::Warga,
        noHpPemohon: $resident->no_hp,
        keterangan: 'Untuk keperluan administrasi.',
        requester: $resident,
        diterimaAt: CarbonImmutable::parse('2026-02-10 13:30:00'),
    );

    expect($serviceRequest->exists)->toBeTrue()
        ->and($serviceRequest->nomor)->toBe('SD-20260210-0001')
        ->and($serviceRequest->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->sumber)->toBe(RequestSource::Warga)
        ->and($serviceRequest->user->is($resident))->toBeTrue()
        ->and($serviceRequest->letterType->is($letterType))->toBeTrue()
        ->and($serviceRequest->nama_pemohon)->toBe($resident->name)
        ->and($serviceRequest->nik_pemohon)->toBe($resident->nik)
        ->and($serviceRequest->no_hp_pemohon)->toBe($resident->no_hp)
        ->and($serviceRequest->keterangan)->toBe('Untuk keperluan administrasi.')
        ->and($serviceRequest->diterima_at->toDateTimeString())->toBe('2026-02-10 13:30:00')
        ->and($serviceRequest->due_at->toDateTimeString())->toBe('2026-02-12 13:30:00')
        ->and($serviceRequest->diproses_at)->toBeNull()
        ->and($serviceRequest->selesai_at)->toBeNull();
});

it('numbers requests sequentially per received date', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 24]);

    $first = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-03-01 08:00:00'), RequestSource::Manual);
    $second = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-03-01 09:15:00'), RequestSource::Manual);
    $nextDay = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-03-02 07:45:00'), RequestSource::Manual);

    expect($first->nomor)->toBe('SD-20260301-0001')
        ->and($second->nomor)->toBe('SD-20260301-0002')
        ->and($nextDay->nomor)->toBe('SD-20260302-0001')
        ->and(ServiceRequest::query()->distinct()->count('nomor'))->toBe(3);
});

it('does not reuse the number of a soft-deleted request', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create();

    $deleted = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-03-05 08:00:00'), RequestSource::Manual);
    $deleted->delete();

    $next = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-03-05 10:00:00'), RequestSource::Manual);

    expect($next->nomor)->toBe('SD-20260305-0002')
        ->and(ServiceRequest::query()->withTrashed()->where('nomor', $next->nomor)->count())->toBe(1);
});

it('continues the daily sequence after the four digit limit', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create();

    ServiceRequest::factory()->create([
        'nomor' => 'SD-20260501-9999',
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-05-01 08:00:00',
    ]);

    $next = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-05-01 09:00:00'), RequestSource::Manual);

    expect($next->nomor)->toBe('SD-20260501-10000');
});

it('keeps the due date snapshot when the letter type SLA changes', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 24]);

    $serviceRequest = createServiceRequestViaAction($letterType, $officer, CarbonImmutable::parse('2026-04-01 10:00:00'), RequestSource::Manual);

    $letterType->update(['sla_jam' => 72]);

    expect($serviceRequest->fresh()->due_at->toDateTimeString())->toBe('2026-04-02 10:00:00');
});

it('records the initial status log at the received time', function (): void {
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 24]);

    $serviceRequest = createServiceRequestViaAction(
        $letterType,
        $resident,
        CarbonImmutable::parse('2026-02-10 13:30:00'),
        requester: $resident,
    );

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBeNull()
        ->and($log->status_ke)->toBe(RequestStatus::Diterima)
        ->and($log->changedBy->is($resident))->toBeTrue()
        ->and($log->created_at->toDateTimeString())->toBe('2026-02-10 13:30:00');
});

it('defaults the received time to now for manual input without a resident account', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-04-05 10:15:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 72]);

    $serviceRequest = app(CreateServiceRequest::class)->handle(
        letterType: $letterType,
        actor: $officer,
        namaPemohon: 'Warga Manual Fiktif',
        nikPemohon: '3204010101010002',
        sumber: RequestSource::Manual,
        noHpPemohon: '081200000002',
    );

    expect($serviceRequest->nomor)->toBe('SD-20260405-0001')
        ->and($serviceRequest->user_id)->toBeNull()
        ->and($serviceRequest->diterima_at->toDateTimeString())->toBe('2026-04-05 10:15:00')
        ->and($serviceRequest->due_at->toDateTimeString())->toBe('2026-04-08 10:15:00')
        ->and($serviceRequest->statusLogs()->sole()->changedBy->is($officer))->toBeTrue();
});
