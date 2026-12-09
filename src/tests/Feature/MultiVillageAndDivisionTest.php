<?php

declare(strict_types=1);

use App\Enums\PhotoBackground;
use App\Enums\RequestStatus;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Village;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('routes a resident request to their registered village and isolates other villages', function (): void {
    Storage::fake('local');

    $desaA = Village::factory()->create(['kode' => 'DESA_A', 'nama' => 'Desa Sukamaju']);
    $desaB = Village::factory()->create(['kode' => 'DESA_B', 'nama' => 'Desa Mekarsari']);

    $wargaA = User::factory()->warga()->forVillage($desaA)->create();
    $wargaB = User::factory()->warga()->forVillage($desaB)->create();

    $perangkatA = User::factory()->perangkatDesa()->forVillage($desaA)->create();
    $kepalaDesaA = User::factory()->kepalaDesa()->forVillage($desaA)->create();
    $kasiPelayananA = User::factory()->adminBidang(VillageDivision::Pelayanan)->forVillage($desaA)->create();
    $perangkatB = User::factory()->perangkatDesa()->forVillage($desaB)->create();
    $admin = User::factory()->admin()->create();

    $letterType = LetterType::factory()->create([
        'kode' => 'KEHILANGAN',
        'nama' => 'Surat Keterangan Kehilangan',
        'bidang' => VillageDivision::Pelayanan,
        'warna_pas_foto' => PhotoBackground::TidakPerlu,
        'dokumen_persyaratan' => ['KTP'],
    ]);

    $this->actingAs($wargaA)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Kehilangan kartu ATM.',
            'dokumen' => [0 => UploadedFile::fake()->image('ktp.jpg')],
        ])
        ->assertRedirect();

    $requestA = ServiceRequest::query()->where('user_id', $wargaA->id)->sole();
    expect($requestA->desa_id)->toBe($desaA->id);

    $requestB = ServiceRequest::factory()
        ->forUser($wargaB)
        ->create([
            'jenis_surat_id' => $letterType->id,
            'bidang' => VillageDivision::Pelayanan,
            'diterima_at' => now()->subHour(),
        ]);

    // Staff in Desa A only see Desa A requests in list, dashboard, and report.
    foreach ([$perangkatA, $kepalaDesaA, $kasiPelayananA] as $staffA) {
        $this->actingAs($staffA)
            ->get(route('permohonan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('requests.total', 1)
                ->where('requests.data.0.id', $requestA->id));

        $this->actingAs($staffA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 1)
                ->where('canFilterVillage', false)
                ->where('activeVillageName', 'Desa Sukamaju'));

        $this->actingAs($staffA)
            ->get(route('rekap.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 1));

        // Cannot inspect Desa B request.
        $this->actingAs($staffA)
            ->get(route('permohonan.show', $requestB))
            ->assertForbidden();
    }

    // Perangkat Desa A cannot update status or verify Desa B request.
    $this->actingAs($perangkatA)
        ->patch(route('permohonan.update-status', $requestB), [
            'status' => RequestStatus::Diproses->value,
        ])
        ->assertForbidden();

    // Perangkat Desa B only sees Desa B request.
    $this->actingAs($perangkatB)
        ->get(route('permohonan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.total', 1)
            ->where('requests.data.0.id', $requestB->id));

    // Global Admin sees both villages and can filter by desa_id.
    $this->actingAs($admin)
        ->get(route('permohonan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.total', 2)
            ->where('canFilterVillage', true));

    $this->actingAs($admin)
        ->get(route('permohonan.index', ['desa_id' => $desaB->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.total', 1)
            ->where('requests.data.0.id', $requestB->id));

    $this->actingAs($admin)
        ->get(route('dashboard', ['desa_id' => $desaA->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 1)
            ->where('canFilterVillage', true));
});

it('assigns manual requests from village officers to their own village', function (): void {
    $desaA = Village::factory()->create(['nama' => 'Desa Sukamaju']);
    $desaB = Village::factory()->create(['nama' => 'Desa Mekarsari']);

    $perangkatA = User::factory()->perangkatDesa()->forVillage($desaA)->create();
    $wargaB = User::factory()->warga()->forVillage($desaB)->create(['nik' => '3204010101900099']);
    $letterType = LetterType::factory()->create(['dokumen_persyaratan' => []]);

    $this->actingAs($perangkatA)
        ->post(route('permohonan.store'), [
            'desa_id' => $desaB->id, // Ignored for village-scoped staff
            'nama_pemohon' => 'Warga Datang Langsung',
            'nik_pemohon' => $wargaB->nik,
            'no_hp_pemohon' => '081234567890',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Keperluan administrasi.',
        ])
        ->assertRedirect(route('permohonan.index'));

    $created = ServiceRequest::query()->sole();

    expect($created->desa_id)->toBe($desaA->id)
        ->and($created->user_id)->toBeNull();
});

it('lets global admin manage villages and protects villages with related data', function (): void {
    $admin = User::factory()->admin()->create();
    $perangkat = User::factory()->perangkatDesa()->create();

    $this->actingAs($perangkat)
        ->get(route('desa.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('desa.store'), [
            'kode' => 'cijambe',
            'nama' => 'Desa Cijambe',
            'kecamatan' => 'Kecamatan Paseh',
            'is_active' => true,
        ])
        ->assertRedirect(route('desa.index'));

    $village = Village::query()->where('kode', 'CIJAMBE')->sole();
    expect($village->nama)->toBe('Desa Cijambe');

    $this->actingAs($admin)
        ->put(route('desa.update', $village), [
            'kode' => 'CIJAMBE',
            'nama' => 'Desa Cijambe Baru',
            'kecamatan' => 'Kecamatan Paseh',
            'is_active' => true,
        ])
        ->assertRedirect(route('desa.index'));

    expect($village->refresh()->nama)->toBe('Desa Cijambe Baru');

    // Attach a user; deleting must be blocked.
    User::factory()->warga()->forVillage($village)->create();

    $this->actingAs($admin)
        ->delete(route('desa.destroy', $village))
        ->assertRedirect(route('desa.index'))
        ->assertSessionHas('error');

    expect(Village::query()->whereKey($village->id)->exists())->toBeTrue();

    // An unused village can be deleted.
    $unused = Village::factory()->create();

    $this->actingAs($admin)
        ->delete(route('desa.destroy', $unused))
        ->assertRedirect(route('desa.index'))
        ->assertSessionHas('success');

    expect(Village::query()->whereKey($unused->id)->exists())->toBeFalse();
});

it('uses Kasi labels for Pemerintahan, Pelayanan, and Kesejahteraan divisions', function (): void {
    expect(VillageDivision::Pemerintahan->label())->toBe('Kasi Pemerintahan')
        ->and(VillageDivision::Pelayanan->label())->toBe('Kasi Pelayanan')
        ->and(VillageDivision::Kesejahteraan->label())->toBe('Kasi Kesejahteraan')
        ->and(VillageDivision::Umum->label())->toBe('Bidang Umum');
});
