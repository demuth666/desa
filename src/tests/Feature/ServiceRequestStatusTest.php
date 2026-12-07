<?php

declare(strict_types=1);

use App\Actions\TransitionServiceRequest;
use App\Enums\RequestStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

it('moves a received request to processing and records the timestamp and log', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-02 09:00:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-01 08:00:00',
        'petugas_id' => null,
    ]);

    $updated = app(TransitionServiceRequest::class)->handle($serviceRequest, $officer, RequestStatus::Diproses);

    expect($updated->status)->toBe(RequestStatus::Diproses)
        ->and($updated->diproses_at?->toDateTimeString())->toBe('2026-03-02 09:00:00')
        ->and($updated->selesai_at)->toBeNull()
        ->and($updated->petugas_id)->toBe($officer->id);

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Diproses)
        ->and($log->diubah_oleh)->toBe($officer->id)
        ->and($log->catatan)->toBeNull()
        ->and($log->created_at?->toDateTimeString())->toBe('2026-03-02 09:00:00');
});

it('keeps the responsible officer already assigned to a processed request', function (): void {
    $existingOfficer = User::factory()->perangkatDesa()->create();
    $actingOfficer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'status' => RequestStatus::Diproses,
        'diproses_at' => '2026-03-02 09:00:00',
        'petugas_id' => $existingOfficer->id,
    ]);

    $updated = app(TransitionServiceRequest::class)->handle($serviceRequest, $actingOfficer, RequestStatus::Selesai);

    expect($updated->status)->toBe(RequestStatus::Selesai)
        ->and($updated->selesai_at)->not->toBeNull()
        ->and($updated->petugas_id)->toBe($existingOfficer->id);
});

it('does not claim responsibility when finishing a request that has no responsible officer', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'status' => RequestStatus::Diproses,
        'diproses_at' => '2026-03-02 09:00:00',
        'petugas_id' => null,
    ]);

    $updated = app(TransitionServiceRequest::class)->handle($serviceRequest, $officer, RequestStatus::Selesai);

    expect($updated->status)->toBe(RequestStatus::Selesai)
        ->and($updated->petugas_id)->toBeNull();
});

it('finishes a processed request and fills the completion timestamp', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-03 10:30:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->diproses()->create([
        'diterima_at' => '2026-03-01 08:00:00',
        'diproses_at' => '2026-03-02 09:00:00',
    ]);

    $updated = app(TransitionServiceRequest::class)->handle(
        $serviceRequest,
        $officer,
        RequestStatus::Selesai,
        'Surat sudah bisa diambil.',
    );

    expect($updated->status)->toBe(RequestStatus::Selesai)
        ->and($updated->selesai_at?->toDateTimeString())->toBe('2026-03-03 10:30:00')
        ->and($updated->catatan)->toBe('Surat sudah bisa diambil.');

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diproses)
        ->and($log->status_ke)->toBe(RequestStatus::Selesai)
        ->and($log->catatan)->toBe('Surat sudah bisa diambil.');
});

it('requires a reason note when rejecting a request', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    expect(fn () => app(TransitionServiceRequest::class)->handle($serviceRequest, $officer, RequestStatus::Ditolak))
        ->toThrow(InvalidStatusTransition::class, 'Catatan alasan wajib diisi saat menolak permohonan.');

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
});

it('rejects a request with the given reason and records the log', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-02 11:00:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'status' => RequestStatus::Diterima,
        'petugas_id' => null,
    ]);

    $updated = app(TransitionServiceRequest::class)->handle(
        $serviceRequest,
        $officer,
        RequestStatus::Ditolak,
        'Persyaratan belum lengkap.',
    );

    expect($updated->status)->toBe(RequestStatus::Ditolak)
        ->and($updated->catatan)->toBe('Persyaratan belum lengkap.')
        ->and($updated->diproses_at)->toBeNull()
        ->and($updated->selesai_at)->toBeNull()
        ->and($updated->petugas_id)->toBeNull();

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Ditolak)
        ->and($log->catatan)->toBe('Persyaratan belum lengkap.');
});

it('lets staff cancel a received request without assigning an officer', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'status' => RequestStatus::Diterima,
        'petugas_id' => null,
    ]);

    $updated = app(TransitionServiceRequest::class)->handle($serviceRequest, $officer, RequestStatus::Dibatalkan);

    expect($updated->status)->toBe(RequestStatus::Dibatalkan)
        ->and($updated->diproses_at)->toBeNull()
        ->and($updated->selesai_at)->toBeNull()
        ->and($updated->petugas_id)->toBeNull();

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Dibatalkan);
});

it('refuses a transition that is not allowed by the business rules', function (RequestStatus $from, RequestStatus $to): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => $from]);

    expect(fn () => app(TransitionServiceRequest::class)->handle($serviceRequest, $officer, $to))
        ->toThrow(InvalidStatusTransition::class);

    expect($serviceRequest->fresh()?->status)->toBe($from)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
})->with([
    'diterima ke selesai' => [RequestStatus::Diterima, RequestStatus::Selesai],
    'diproses ke diterima' => [RequestStatus::Diproses, RequestStatus::Diterima],
    'diproses ke dibatalkan' => [RequestStatus::Diproses, RequestStatus::Dibatalkan],
    'selesai ke diproses' => [RequestStatus::Selesai, RequestStatus::Diproses],
    'ditolak ke selesai' => [RequestStatus::Ditolak, RequestStatus::Selesai],
    'dibatalkan ke diproses' => [RequestStatus::Dibatalkan, RequestStatus::Diproses],
]);

it('rechecks the current status inside the transaction', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    // Another officer processed the request after this page was opened.
    $serviceRequest->update([
        'status' => RequestStatus::Diproses,
        'diproses_at' => CarbonImmutable::now(),
    ]);

    expect(fn () => app(TransitionServiceRequest::class)->handle($serviceRequest, $officer, RequestStatus::Diproses))
        ->toThrow(InvalidStatusTransition::class);

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Diproses)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
});

it('shows the request detail with full NIK, valid transitions, and timeline to staff', function (string $roleState): void {
    $officer = User::factory()->{$roleState}()->create(['name' => 'Petugas Fiktif']);
    $resident = User::factory()->warga()->create([
        'name' => 'Sari Wulandari',
        'nik' => '3204010101010001',
    ]);
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Usaha', 'sla_jam' => 48]);
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'nomor' => 'SD-20260210-0001',
        'jenis_surat_id' => $letterType->id,
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-02-10 09:00:00',
        'due_at' => '2026-02-12 09:00:00',
    ]);

    $serviceRequest->statusLogs()->create([
        'status_dari' => null,
        'status_ke' => RequestStatus::Diterima,
        'diubah_oleh' => $resident->id,
        'catatan' => null,
    ])->forceFill(['created_at' => '2026-02-10 09:00:00'])->save();

    $this->actingAs($officer)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan/show', false)
            ->where('request.nomor', 'SD-20260210-0001')
            ->where('request.status', RequestStatus::Diterima->value)
            ->where('request.is_final', false)
            ->where('request.sumber_label', 'Manual')
            ->where('request.pemohon.nama', 'Sari Wulandari')
            ->where('request.pemohon.nik', '3204010101010001')
            ->where('request.can_update_status', true)
            ->where('request.valid_transitions', fn (Collection $transitions): bool => $transitions->all() === [
                RequestStatus::Diproses->value,
                RequestStatus::PerluRevisi->value,
                RequestStatus::Ditolak->value,
                RequestStatus::Dibatalkan->value,
            ])
            ->has('request.timeline', 1)
            ->where('request.timeline.0.status', RequestStatus::Diterima->value)
            ->where('request.timeline.0.actor', 'Sari Wulandari')
        );
})->with([
    'admin' => ['admin'],
    'perangkat desa' => ['perangkatDesa'],
]);

it('masks the NIK and hides status actions from the head of village', function (): void {
    $head = User::factory()->kepalaDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'nik_pemohon' => '3204010101010001',
        'status' => RequestStatus::Diterima,
    ]);

    $this->actingAs($head)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan/show', false)
            ->where('request.pemohon.nik', '3204********0001')
            ->where('request.can_update_status', false)
            ->has('request.valid_transitions', 0)
        );
});

it('shows no status actions for a request in a final status', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->selesai()->create();

    $this->actingAs($officer)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('request.status', RequestStatus::Selesai->value)
            ->where('request.is_final', true)
            ->where('request.can_update_status', false)
            ->has('request.valid_transitions', 0)
        );
});

it('updates the status through the detail page and records the log', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-02 09:00:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($officer)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Diproses->value,
            'catatan' => 'Berkas sedang diperiksa.',
        ])
        ->assertRedirect(route('permohonan.show', $serviceRequest))
        ->assertSessionHas('success', 'Status permohonan diperbarui menjadi Diproses.');

    $serviceRequest->refresh();

    expect($serviceRequest->status)->toBe(RequestStatus::Diproses)
        ->and($serviceRequest->diproses_at?->toDateTimeString())->toBe('2026-03-02 09:00:00')
        ->and($serviceRequest->catatan)->toBe('Berkas sedang diperiksa.')
        ->and($serviceRequest->petugas_id)->toBe($officer->id);

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Diproses)
        ->and($log->diubah_oleh)->toBe($officer->id)
        ->and($log->catatan)->toBe('Berkas sedang diperiksa.');
});

it('rejects an illegal transition submitted from the detail page', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($officer)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Selesai->value,
        ])
        ->assertRedirect(route('permohonan.show', $serviceRequest))
        ->assertSessionHas('error', 'Status Diterima tidak dapat diubah menjadi Selesai.');

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
});

it('requires a reason note when rejecting through the detail page', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($officer)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Ditolak->value,
        ])
        ->assertSessionHasErrors('catatan');

    $this->actingAs($officer)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Ditolak->value,
            'catatan' => '   ',
        ])
        ->assertSessionHasErrors('catatan');

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
});

it('rejects a request through the detail page with the given reason', function (): void {
    $officer = User::factory()->admin()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($officer)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Ditolak->value,
            'catatan' => 'Surat pengantar RT belum dilampirkan.',
        ])
        ->assertRedirect(route('permohonan.show', $serviceRequest))
        ->assertSessionHas('success', 'Status permohonan diperbarui menjadi Ditolak.');

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Ditolak)
        ->and($serviceRequest->fresh()?->catatan)->toBe('Surat pengantar RT belum dilampirkan.');
});

it('does not let residents open or update the staff detail page', function (): void {
    $user = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($user)->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($user)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Diproses->value,
        ])
        ->assertForbidden();

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Diterima);
});

it('does not let the head of village change a request status', function (): void {
    $head = User::factory()->kepalaDesa()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($head)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Diproses->value,
        ])
        ->assertForbidden();

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Diterima);
});
