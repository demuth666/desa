<?php

declare(strict_types=1);

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

it('shows only the resident own requests, newest first', function (): void {
    $resident = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();

    $older = ServiceRequest::factory()->forUser($resident)->create([
        'nomor' => 'SD-20260210-0001',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-02-10 09:00:00',
    ]);

    $newer = ServiceRequest::factory()->forUser($resident)->create([
        'nomor' => 'SD-20260212-0001',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-02-12 09:00:00',
    ]);

    ServiceRequest::factory()->for($otherResident)->create([
        'nomor' => 'SD-20260213-0001',
        'diterima_at' => '2026-02-13 09:00:00',
    ]);

    $this->actingAs($resident)
        ->get(route('permohonan-saya.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/index', false)
            ->has('requests.data', 2)
            ->where('requests.data', fn (Collection $requests): bool => $requests->pluck('nomor')->all() === [$newer->nomor, $older->nomor])
            ->where('requests.data.0.status', RequestStatus::Selesai->value)
        );
});

it('submits a request using the resident profile data and snapshots the due date', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-02 10:00:00'));

    $resident = User::factory()->warga()->create([
        'name' => 'Sari Wulandari',
        'nik' => '3204010101010001',
        'no_hp' => '081200000001',
    ]);
    $otherResident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 48]);

    $response = $this->actingAs($resident)->post(route('permohonan-saya.store'), [
        'jenis_surat_id' => $letterType->id,
        'keterangan' => 'Untuk keperluan pendaftaran sekolah.',
        // Extra keys must never override the resident profile or status.
        'nama_pemohon' => 'Pemohon Palsu',
        'nik_pemohon' => '3204010101019999',
        'user_id' => $otherResident->id,
        'status' => RequestStatus::Selesai->value,
        'sumber' => RequestSource::Manual->value,
    ]);

    $serviceRequest = ServiceRequest::query()->sole();

    $response->assertRedirect(route('permohonan-saya.show', $serviceRequest))
        ->assertSessionHas('success', 'Permohonan berhasil dikirim. Nomor Anda '.$serviceRequest->nomor.'.');

    expect($serviceRequest->nomor)->toBe('SD-20260302-0001')
        ->and($serviceRequest->user_id)->toBe($resident->id)
        ->and($serviceRequest->nama_pemohon)->toBe('Sari Wulandari')
        ->and($serviceRequest->nik_pemohon)->toBe('3204010101010001')
        ->and($serviceRequest->no_hp_pemohon)->toBe('081200000001')
        ->and($serviceRequest->jenis_surat_id)->toBe($letterType->id)
        ->and($serviceRequest->keterangan)->toBe('Untuk keperluan pendaftaran sekolah.')
        ->and($serviceRequest->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->sumber)->toBe(RequestSource::Warga)
        ->and($serviceRequest->diterima_at->toDateTimeString())->toBe('2026-03-02 10:00:00')
        ->and($serviceRequest->due_at->toDateTimeString())->toBe('2026-03-04 10:00:00');

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBeNull()
        ->and($log->status_ke)->toBe(RequestStatus::Diterima)
        ->and($log->diubah_oleh)->toBe($resident->id);
});

it('rejects an inactive letter type on submission', function (): void {
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['is_active' => false]);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Untuk keperluan administrasi.',
        ])
        ->assertSessionHasErrors('jenis_surat_id');

    $this->assertDatabaseCount('permohonan', 0);
});

it('validates the letter type and the purpose', function (): void {
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create();

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [])
        ->assertSessionHasErrors(['jenis_surat_id', 'keterangan']);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => 999999,
            'keterangan' => 'Untuk keperluan administrasi.',
        ])
        ->assertSessionHasErrors('jenis_surat_id');

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => str_repeat('a', 1001),
        ])
        ->assertSessionHasErrors('keterangan');

    $this->assertDatabaseCount('permohonan', 0);
});

it('shows the submission form with active letter types and a masked profile', function (): void {
    $resident = User::factory()->warga()->create([
        'nik' => '3204010101010001',
        'no_hp' => '081200000001',
    ]);
    $active = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);
    LetterType::factory()->create(['is_active' => false]);

    $this->actingAs($resident)
        ->get(route('permohonan-saya.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/create', false)
            ->where('letterTypes', fn (Collection $types): bool => $types->pluck('id')->all() === [$active->id])
            ->where('applicant.nik', '3204********0001')
            ->where('applicant.no_hp', '081200000001')
        );
});

it('shows the resident own request detail with its status timeline', function (): void {
    $resident = User::factory()->warga()->create([
        'nik' => '3204010101010001',
    ]);
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Fiktif']);
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Usaha']);
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'nomor' => 'SD-20260210-0001',
        'jenis_surat_id' => $letterType->id,
        'status' => RequestStatus::Diproses,
        'diterima_at' => '2026-02-10 09:00:00',
        'diproses_at' => '2026-02-10 13:00:00',
    ]);

    $serviceRequest->statusLogs()->create([
        'status_dari' => null,
        'status_ke' => RequestStatus::Diterima,
        'diubah_oleh' => $resident->id,
    ])->forceFill(['created_at' => '2026-02-10 09:00:00'])->save();

    $serviceRequest->statusLogs()->create([
        'status_dari' => RequestStatus::Diterima,
        'status_ke' => RequestStatus::Diproses,
        'diubah_oleh' => $officer->id,
        'catatan' => 'Berkas sedang diperiksa.',
    ]);

    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/show', false)
            ->where('request.nomor', 'SD-20260210-0001')
            ->where('request.status', RequestStatus::Diproses->value)
            ->where('request.jenis_surat.nama', 'Surat Keterangan Usaha')
            ->where('request.pemohon.nik', '3204********0001')
            ->where('request.can_cancel', false)
            ->has('request.timeline', 2)
            ->where('request.timeline.0.status', RequestStatus::Diterima->value)
            ->where('request.timeline.0.catatan', null)
            ->where('request.timeline.1.status', RequestStatus::Diproses->value)
            ->where('request.timeline.1.actor', 'Petugas Fiktif')
            ->where('request.timeline.1.catatan', 'Berkas sedang diperiksa.')
        );
});

it('marks a received request as cancellable on the detail page', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'status' => RequestStatus::Diterima,
    ]);

    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('request.can_cancel', true));
});

it('prevents residents from opening another resident request', function (): void {
    $resident = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->for($otherResident)->create();

    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertForbidden();
});

it('cancels a received request owned by the resident and records the log', function (): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create([
        'status' => RequestStatus::Diterima,
    ]);

    $this->actingAs($resident)
        ->patch(route('permohonan-saya.cancel', $serviceRequest))
        ->assertRedirect(route('permohonan-saya.show', $serviceRequest))
        ->assertSessionHas('success', 'Permohonan berhasil dibatalkan.');

    expect($serviceRequest->fresh()->status)->toBe(RequestStatus::Dibatalkan)
        ->and($serviceRequest->fresh()->diproses_at)->toBeNull()
        ->and($serviceRequest->fresh()->selesai_at)->toBeNull();

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Dibatalkan)
        ->and($log->diubah_oleh)->toBe($resident->id);
});

it('does not let residents cancel a request that is no longer received', function (RequestStatus $status): void {
    $resident = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($resident)->create(['status' => $status]);

    $this->actingAs($resident)
        ->patch(route('permohonan-saya.cancel', $serviceRequest))
        ->assertForbidden();

    expect($serviceRequest->fresh()->status)->toBe($status)
        ->and($serviceRequest->statusLogs()->count())->toBe(0);
})->with([
    'diproses' => [RequestStatus::Diproses],
    'selesai' => [RequestStatus::Selesai],
    'ditolak' => [RequestStatus::Ditolak],
    'dibatalkan' => [RequestStatus::Dibatalkan],
]);

it('does not let residents cancel another resident request', function (): void {
    $resident = User::factory()->warga()->create();
    $owner = User::factory()->warga()->create();
    $serviceRequest = ServiceRequest::factory()->forUser($owner)->create([
        'status' => RequestStatus::Diterima,
    ]);

    $this->actingAs($resident)
        ->patch(route('permohonan-saya.cancel', $serviceRequest))
        ->assertForbidden();

    expect($serviceRequest->fresh()->status)->toBe(RequestStatus::Diterima);
});

it('does not let staff use the resident request pages', function (): void {
    $admin = User::factory()->admin()->create();
    $serviceRequest = ServiceRequest::factory()->create(['status' => RequestStatus::Diterima]);

    $this->actingAs($admin)->get(route('permohonan-saya.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('permohonan-saya.create'))->assertForbidden();
    $this->actingAs($admin)->get(route('permohonan-saya.show', $serviceRequest))->assertForbidden();
});
