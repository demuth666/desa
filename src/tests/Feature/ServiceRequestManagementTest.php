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

it('lists every request for staff with masked NIK and source labels', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $resident = User::factory()->warga()->create([
        'name' => 'Sari Wulandari',
        'nik' => '3204010101010001',
    ]);
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);

    ServiceRequest::factory()->create([
        'nomor' => 'SD-20260211-0001',
        'nama_pemohon' => 'Warga Impor Fiktif',
        'nik_pemohon' => '3204010101010003',
        'jenis_surat_id' => $letterType->id,
        'sumber' => RequestSource::Import,
        'diterima_at' => '2026-02-11 08:00:00',
    ]);

    ServiceRequest::factory()->forUser($resident)->create([
        'nomor' => 'SD-20260212-0001',
        'jenis_surat_id' => $letterType->id,
        'sumber' => RequestSource::Warga,
        'diterima_at' => '2026-02-12 08:00:00',
    ]);

    ServiceRequest::factory()->create([
        'nomor' => 'SD-20260213-0001',
        'nama_pemohon' => 'Warga Manual Fiktif',
        'nik_pemohon' => '3204010101010002',
        'jenis_surat_id' => $letterType->id,
        'sumber' => RequestSource::Manual,
        'diterima_at' => '2026-02-13 08:00:00',
    ]);

    $this->actingAs($officer)
        ->get(route('permohonan.index'))
        ->assertOk()
        ->assertDontSee('3204010101010001')
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan/index', false)
            ->has('requests.data', 3)
            ->where('requests.total', 3)
            ->where('requests.data.0.nomor', 'SD-20260213-0001')
            ->where('requests.data.0.sumber', RequestSource::Manual->value)
            ->where('requests.data.0.sumber_label', 'Manual')
            ->where('requests.data.0.nik', '3204********0002')
            ->where('requests.data.1.nomor', 'SD-20260212-0001')
            ->where('requests.data.1.nik', '3204********0001')
            ->where('requests.data.1.jenis_surat', 'Surat Keterangan Domisili')
            ->where('requests.data.2.sumber', RequestSource::Import->value)
            ->where('requests.data.2.sumber_label', 'Impor')
            ->where('canCreateManual', true)
        );
});

it('searches requests by number, applicant name, or NIK', function (): void {
    $officer = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();

    $sari = ServiceRequest::factory()->create([
        'nomor' => 'SD-20260210-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'nik_pemohon' => '3204010101010001',
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-02-10 08:00:00',
    ]);

    $budi = ServiceRequest::factory()->create([
        'nomor' => 'SD-20260211-0001',
        'nama_pemohon' => 'Budi Santoso',
        'nik_pemohon' => '3204010101010002',
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-02-11 08:00:00',
    ]);

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['q' => 'sari']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.q', 'sari')
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $sari->nomor)
        );

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['q' => 'SD-20260211']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $budi->nomor)
        );

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['q' => '3204010101010001']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $sari->nomor)
        );

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['q' => '%']))
        ->assertInertia(fn (Assert $page) => $page->has('requests.data', 0));
});

it('filters requests by status, letter type, and source', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $domisili = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);
    $usaha = LetterType::factory()->create(['nama' => 'Surat Keterangan Usaha']);

    $receivedFromResident = ServiceRequest::factory()->create([
        'nomor' => 'SD-20260210-0001',
        'jenis_surat_id' => $domisili->id,
        'status' => RequestStatus::Diterima,
        'sumber' => RequestSource::Warga,
        'diterima_at' => '2026-02-10 08:00:00',
    ]);

    $finishedManual = ServiceRequest::factory()->create([
        'nomor' => 'SD-20260211-0001',
        'jenis_surat_id' => $usaha->id,
        'status' => RequestStatus::Selesai,
        'sumber' => RequestSource::Manual,
        'diterima_at' => '2026-02-11 08:00:00',
    ]);

    $receivedManual = ServiceRequest::factory()->create([
        'nomor' => 'SD-20260212-0001',
        'jenis_surat_id' => $domisili->id,
        'status' => RequestStatus::Diterima,
        'sumber' => RequestSource::Manual,
        'diterima_at' => '2026-02-12 08:00:00',
    ]);

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['status' => RequestStatus::Selesai->value]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $finishedManual->nomor)
        );

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['jenis_surat_id' => $domisili->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 2)
            ->where('requests.data', fn (Collection $requests): bool => $requests->pluck('nomor')->all() === [
                $receivedManual->nomor,
                $receivedFromResident->nomor,
            ])
        );

    $this->actingAs($officer)
        ->get(route('permohonan.index', ['status' => RequestStatus::Diterima->value, 'sumber' => RequestSource::Manual->value]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $receivedManual->nomor)
        );
});

it('paginates the staff request list', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create();

    foreach (range(1, 16) as $index) {
        ServiceRequest::factory()->create([
            'nomor' => sprintf('SD-20260201-%04d', $index),
            'jenis_surat_id' => $letterType->id,
            'diterima_at' => '2026-02-01 08:00:00',
        ]);
    }

    $this->actingAs($officer)
        ->get(route('permohonan.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 15)
            ->where('requests.total', 16)
            ->where('requests.current_page', 1)
            ->where('requests.last_page', 2)
        );
});

it('shows the manual form with only active letter types and a WIB default time', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-02 09:45:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $active = LetterType::factory()->create(['nama' => 'Surat Keterangan Usaha']);
    LetterType::factory()->create(['is_active' => false]);

    $this->actingAs($officer)
        ->get(route('permohonan.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan/create', false)
            ->where('letterTypes', fn (Collection $types): bool => $types->pluck('id')->all() === [$active->id])
            ->where('defaultDiterimaAt', '2026-03-02T09:45')
        );
});

it('records a manual request and links a matching resident account', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-02 09:00:00'));

    $officer = User::factory()->perangkatDesa()->create();
    $resident = User::factory()->warga()->create([
        'name' => 'Sari Wulandari',
        'nik' => '3204010101010001',
    ]);
    $letterType = LetterType::factory()->create(['sla_jam' => 48]);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Sari Wulandari',
            'nik_pemohon' => '3204010101010001',
            'no_hp_pemohon' => '081200000001',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Untuk keperluan pendaftaran sekolah.',
            'diterima_at' => '2026-03-02T08:30',
        ])
        ->assertRedirect(route('permohonan.index'))
        ->assertSessionHas('success', 'Permohonan manual berhasil dicatat. Nomor SD-20260302-0001.');

    $serviceRequest = ServiceRequest::query()->sole();

    expect($serviceRequest->nomor)->toBe('SD-20260302-0001')
        ->and($serviceRequest->user_id)->toBe($resident->id)
        ->and($serviceRequest->nama_pemohon)->toBe('Sari Wulandari')
        ->and($serviceRequest->nik_pemohon)->toBe('3204010101010001')
        ->and($serviceRequest->no_hp_pemohon)->toBe('081200000001')
        ->and($serviceRequest->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->sumber)->toBe(RequestSource::Manual)
        ->and($serviceRequest->diterima_at->toDateTimeString())->toBe('2026-03-02 08:30:00')
        ->and($serviceRequest->due_at->toDateTimeString())->toBe('2026-03-04 08:30:00');

    $log = $serviceRequest->statusLogs()->sole();

    expect($log->status_dari)->toBeNull()
        ->and($log->status_ke)->toBe(RequestStatus::Diterima)
        ->and($log->diubah_oleh)->toBe($officer->id)
        ->and($log->created_at->toDateTimeString())->toBe('2026-03-02 08:30:00');

    $this->actingAs($officer)
        ->get(route('permohonan.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $serviceRequest->nomor)
            ->where('requests.data.0.sumber', RequestSource::Manual->value)
            ->where('requests.data.0.sumber_label', 'Manual')
        );
});

it('records a manual request without an account and defaults the received time to now', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-04-05 10:15:00'));

    $officer = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 72]);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Manual Fiktif',
            'nik_pemohon' => '3204010101010099',
            'no_hp_pemohon' => '081200000099',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Warga datang langsung ke kantor desa.',
        ])
        ->assertRedirect(route('permohonan.index'));

    $serviceRequest = ServiceRequest::query()->sole();

    expect($serviceRequest->user_id)->toBeNull()
        ->and($serviceRequest->no_hp_pemohon)->toBe('081200000099')
        ->and($serviceRequest->sumber)->toBe(RequestSource::Manual)
        ->and($serviceRequest->diterima_at->toDateTimeString())->toBe('2026-04-05 10:15:00')
        ->and($serviceRequest->due_at->toDateTimeString())->toBe('2026-04-08 10:15:00');
});

it('validates the manual request input', function (): void {
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create();
    LetterType::factory()->create(['is_active' => false]);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [])
        ->assertSessionHasErrors(['nama_pemohon', 'nik_pemohon', 'no_hp_pemohon', 'jenis_surat_id', 'keterangan']);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Fiktif',
            'nik_pemohon' => '320401010101001',
            'no_hp_pemohon' => '081200000001',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Keterangan.',
        ])
        ->assertSessionHasErrors('nik_pemohon');

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Fiktif',
            'nik_pemohon' => '3204010101010001',
            'no_hp_pemohon' => '081200000001',
            'jenis_surat_id' => LetterType::where('is_active', false)->sole()->id,
            'keterangan' => 'Keterangan.',
        ])
        ->assertSessionHasErrors('jenis_surat_id');

    $this->assertDatabaseCount('permohonan', 0);
});

it('does not let residents browse the staff request list', function (): void {
    $resident = User::factory()->warga()->create();

    $this->actingAs($resident)
        ->get(route('permohonan.index'))
        ->assertForbidden();
});

it('lets the head of village read the list without the manual input action', function (): void {
    $head = User::factory()->kepalaDesa()->create();

    $this->actingAs($head)
        ->get(route('permohonan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan/index', false)
            ->where('canCreateManual', false)
        );
});

it('does not let other roles record manual requests', function (string $roleState): void {
    $user = User::factory()->{$roleState}()->create();
    $letterType = LetterType::factory()->create();

    $this->actingAs($user)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Fiktif',
            'nik_pemohon' => '3204010101010001',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Keterangan.',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('permohonan', 0);
})->with([
    'kepala desa' => ['kepalaDesa'],
    'warga' => ['warga'],
]);
