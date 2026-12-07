<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\PhotoBackground;
use App\Enums\RequestMessageType;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('lets a resident update profile identity and upload KTP, dual 3x4 photos, NPWP, and education document', function (): void {
    Storage::fake('local');

    $resident = User::factory()->warga()->create([
        'name' => 'Siti Lama',
        'nik' => '3204010101010010',
        'no_hp' => '081211111111',
    ]);

    $response = $this->actingAs($resident)->post(route('profile.update'), [
        '_method' => 'patch',
        'name' => 'Siti Aminah',
        'email' => $resident->email,
        'nik' => '3204010101010010',
        'no_hp' => '081222222222',
        'alamat' => 'Dusun Sukamaju RT 02 RW 05',
        'npwp' => '12.345.678.9-012.345',
        'pendidikan_terakhir' => EducationLevel::S1->value,
        'foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 500),
        'pas_foto_biru' => UploadedFile::fake()->image('foto-biru.jpg', 300, 400),
        'pas_foto_merah' => UploadedFile::fake()->image('foto-merah.jpg', 300, 400),
        'foto_npwp' => UploadedFile::fake()->create('npwp.pdf', 150, 'application/pdf'),
        'dokumen_pendidikan' => UploadedFile::fake()->create('ijazah.pdf', 250, 'application/pdf'),
    ]);

    $response->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    $resident->refresh();

    expect($resident->name)->toBe('Siti Aminah')
        ->and($resident->alamat)->toBe('Dusun Sukamaju RT 02 RW 05')
        ->and($resident->npwp)->toBe('12.345.678.9-012.345')
        ->and($resident->pendidikan_terakhir)->toBe(EducationLevel::S1)
        ->and($resident->foto_ktp_path)->not->toBeNull()
        ->and($resident->pas_foto_biru_path)->not->toBeNull()
        ->and($resident->pas_foto_merah_path)->not->toBeNull()
        ->and($resident->foto_npwp_path)->not->toBeNull()
        ->and($resident->dokumen_pendidikan_path)->not->toBeNull();

    Storage::disk('local')->assertExists($resident->foto_ktp_path);
    Storage::disk('local')->assertExists($resident->pas_foto_biru_path);
    Storage::disk('local')->assertExists($resident->pas_foto_merah_path);

    $this->actingAs($resident)
        ->get(route('profile.document.show', ['jenis' => 'pas_foto_biru']))
        ->assertOk();
});

it('auto-attaches KTP and matching background 3x4 photo from profile when submitting a request', function (): void {
    Storage::fake('local');

    $resident = User::factory()->warga()->create([
        'name' => 'Budi Pratama',
        'nik' => '3204010101010020',
        'no_hp' => '081233334444',
        'alamat' => 'Dusun Mekarsari RT 01',
    ]);

    $ktpPath = UploadedFile::fake()->image('ktp.jpg', 600, 400)->storeAs('profil/'.$resident->id, 'ktp.jpg', 'local');
    $biruPath = UploadedFile::fake()->image('biru.jpg', 300, 400)->storeAs('profil/'.$resident->id, 'biru.jpg', 'local');
    $merahPath = UploadedFile::fake()->image('merah.jpg', 300, 400)->storeAs('profil/'.$resident->id, 'merah.jpg', 'local');

    $resident->update([
        'foto_ktp_path' => $ktpPath,
        'pas_foto_biru_path' => $biruPath,
        'pas_foto_merah_path' => $merahPath,
    ]);

    $letterType = LetterType::factory()->create([
        'nama' => 'Surat Pengantar SKCK',
        'bidang' => VillageDivision::Pemerintahan,
        'warna_pas_foto' => PhotoBackground::Merah,
        'dokumen_persyaratan' => ['KTP', 'Surat Pengantar RT/RW'],
    ]);

    // Missing required red photo on another user should fail validation.
    $residentWithoutPhoto = User::factory()->warga()->create();
    $this->actingAs($residentWithoutPhoto)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Pembuatan SKCK.',
            'dokumen' => [
                0 => UploadedFile::fake()->image('ktp.jpg'),
                1 => UploadedFile::fake()->create('rt.pdf', 100, 'application/pdf'),
            ],
        ])
        ->assertSessionHasErrors('pas_foto');

    // Resident with profile KTP & red 3x4 photo only needs to upload Surat Pengantar RT/RW.
    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Melamar pekerjaan.',
            'dokumen' => [
                1 => UploadedFile::fake()->create('pengantar-rt.pdf', 120, 'application/pdf'),
            ],
        ])
        ->assertRedirect();

    $serviceRequest = ServiceRequest::query()->where('user_id', $resident->id)->sole();
    $documents = $serviceRequest->documents()->get();

    expect($serviceRequest->alamat_pemohon)->toBe('Dusun Mekarsari RT 01')
        ->and($serviceRequest->bidang)->toBe(VillageDivision::Pemerintahan)
        ->and($serviceRequest->verifikasi_umum_status)->toBe(VerificationStatus::Menunggu)
        ->and($documents)->toHaveCount(3)
        ->and($documents->pluck('nama_dokumen')->all())->toContain('KTP', 'Pas Foto 3x4 Latar Merah', 'Surat Pengantar RT/RW');

    $profileKtp = $documents->firstWhere('nama_dokumen', 'KTP');
    expect($profileKtp?->sumber)->toBe('profil');
});

it('lets Bidang Umum verify or request revision with messages, and lets resident resubmit after fixing profile and docs', function (): void {
    Storage::fake('local');

    $resident = User::factory()->warga()->create([
        'name' => 'Andi Salah Nama',
        'nik' => '3204010101010030',
        'alamat' => 'Alamat Lama',
    ]);
    $bidangUmum = User::factory()->bidangUmum()->create(['name' => 'Petugas Umum']);
    $adminPemerintahan = User::factory()->adminBidang(VillageDivision::Pemerintahan)->create(['name' => 'Admin Pemerintahan']);
    $adminKesra = User::factory()->adminBidang(VillageDivision::Kesejahteraan)->create(['name' => 'Admin Kesra']);

    $letterType = LetterType::factory()->create([
        'nama' => 'Surat Keterangan Domisili',
        'bidang' => VillageDivision::Pemerintahan,
        'dokumen_persyaratan' => ['Surat Pengantar RT/RW'],
    ]);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Domisili tempat tinggal.',
            'dokumen' => [
                0 => UploadedFile::fake()->create('rt-lama.pdf', 100, 'application/pdf'),
            ],
        ])
        ->assertRedirect();

    $serviceRequest = ServiceRequest::query()->sole();
    $doc = $serviceRequest->documents()->sole();

    // Admin Kesra cannot access Pemerintahan request, while Admin Pemerintahan & Bidang Umum can.
    $this->actingAs($adminKesra)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertForbidden();

    $this->actingAs($adminPemerintahan)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertOk();

    // Bidang Umum requests revision and flags the document.
    $this->actingAs($bidangUmum)
        ->post(route('permohonan.verify-documents', $serviceRequest), [
            'decision' => 'revise',
            'catatan' => 'Nama di profil belum sesuai KTP dan surat pengantar RT buram.',
            'dokumen_revisi_ids' => [$doc->id],
        ])
        ->assertRedirect(route('permohonan.show', $serviceRequest));

    $serviceRequest->refresh();
    $doc->refresh();

    expect($serviceRequest->status)->toBe(RequestStatus::PerluRevisi)
        ->and($serviceRequest->verifikasi_umum_status)->toBe(VerificationStatus::PerluRevisi)
        ->and($doc->perlu_revisi)->toBeTrue()
        ->and($serviceRequest->messages()->where('tipe', RequestMessageType::RevisiDiminta)->exists())->toBeTrue();

    // Resident updates their profile name & address, then resubmits with a new RT letter.
    $this->actingAs($resident)
        ->patch(route('profile.update'), [
            'name' => 'Andi Pratama',
            'email' => $resident->email,
            'nik' => $resident->nik,
            'no_hp' => $resident->no_hp,
            'alamat' => 'Dusun Baru RT 03',
        ])
        ->assertRedirect(route('profile.edit'));

    $resident->refresh();

    $this->actingAs($resident)
        ->post(route('permohonan-saya.resubmit', $serviceRequest), [
            'pesan' => 'Nama profil dan surat pengantar RT sudah diperbaiki.',
            'dokumen_revisi' => [
                $doc->id => UploadedFile::fake()->create('rt-baru.pdf', 150, 'application/pdf'),
            ],
        ])
        ->assertRedirect(route('permohonan-saya.show', $serviceRequest));

    $serviceRequest->refresh();
    $doc->refresh();

    expect($serviceRequest->status)->toBe(RequestStatus::Diterima)
        ->and($serviceRequest->verifikasi_umum_status)->toBe(VerificationStatus::Menunggu)
        ->and($serviceRequest->nama_pemohon)->toBe('Andi Pratama')
        ->and($serviceRequest->alamat_pemohon)->toBe('Dusun Baru RT 03')
        ->and($doc->nama_file)->toBe('rt-baru.pdf')
        ->and($doc->perlu_revisi)->toBeFalse();

    // Bidang Umum verifies documents and forwards to Admin Pemerintahan.
    $this->actingAs($bidangUmum)
        ->post(route('permohonan.verify-documents', $serviceRequest), [
            'decision' => 'approve',
            'advance' => true,
            'catatan' => 'Data dan dokumen sudah sesuai.',
        ])
        ->assertRedirect(route('permohonan.show', $serviceRequest));

    $serviceRequest->refresh();

    expect($serviceRequest->status)->toBe(RequestStatus::Diproses)
        ->and($serviceRequest->verifikasi_umum_status)->toBe(VerificationStatus::Disetujui)
        ->and($serviceRequest->diverifikasi_umum_oleh)->toBe($bidangUmum->id);

    // Admin Pemerintahan finishes the request.
    $this->actingAs($adminPemerintahan)
        ->patch(route('permohonan.update-status', $serviceRequest), [
            'status' => RequestStatus::Selesai->value,
            'catatan' => 'Surat domisili selesai dicetak.',
        ])
        ->assertRedirect(route('permohonan.show', $serviceRequest));

    expect($serviceRequest->fresh()?->status)->toBe(RequestStatus::Selesai);

    // Resident detail page reflects all stages & messages.
    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/show', false)
            ->where('request.status', RequestStatus::Selesai->value)
            ->where('request.verifikasi_umum_status', VerificationStatus::Disetujui->value)
            ->where('request.bidang_label', VillageDivision::Pemerintahan->label())
        );
});

it('forbids admin bidang and bidang umum from accessing admin-only management routes', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get('/dashboard')->assertOk();
    $this->actingAs($user)->get('/permohonan')->assertOk();
    $this->actingAs($user)->get('/jenis-surat')->assertForbidden();
    $this->actingAs($user)->get('/pengguna')->assertForbidden();
    $this->actingAs($user)->get('/permohonan-saya')->assertForbidden();
})->with([
    'bidang umum' => [UserRole::BidangUmum],
    'admin bidang' => [UserRole::AdminBidang],
]);
