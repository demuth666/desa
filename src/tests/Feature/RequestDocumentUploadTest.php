<?php

declare(strict_types=1);

use App\Enums\RequestSource;
use App\Models\LetterType;
use App\Models\RequestDocument;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('requires residents to upload every required document for the selected letter type', function (): void {
    Storage::fake('local');

    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create([
        'nama' => 'Surat Keterangan Domisili',
        'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
    ]);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Untuk keperluan administrasi pindah domisili.',
            'dokumen' => [
                0 => UploadedFile::fake()->create('ktp.pdf', 200, 'application/pdf'),
            ],
        ])
        ->assertSessionHasErrors(['dokumen.1', 'dokumen.2']);

    $this->assertDatabaseCount('permohonan', 0);
    $this->assertDatabaseCount('permohonan_dokumen', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('rejects unsupported file formats and files larger than 2 MB', function (): void {
    Storage::fake('local');

    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create([
        'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)'],
    ]);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Untuk keperluan sekolah.',
            'dokumen' => [
                0 => UploadedFile::fake()->create('catatan.txt', 100, 'text/plain'),
                1 => UploadedFile::fake()->create('kk.pdf', 2049, 'application/pdf'),
            ],
        ])
        ->assertSessionHasErrors(['dokumen.0', 'dokumen.1']);

    $this->assertDatabaseCount('permohonan', 0);
    $this->assertDatabaseCount('permohonan_dokumen', 0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('stores uploaded documents privately and exposes them on resident and staff detail pages', function (): void {
    Storage::fake('local');

    $resident = User::factory()->warga()->create();
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create([
        'nama' => 'Surat Keterangan Usaha',
        'dokumen_persyaratan' => ['KTP', 'Foto Tempat Usaha'],
    ]);

    $ktp = UploadedFile::fake()->create('ktp-pemohon.pdf', 400, 'application/pdf');
    $foto = UploadedFile::fake()->image('warung.png', 600, 400);

    $this->actingAs($resident)
        ->post(route('permohonan-saya.store'), [
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Pengajuan SKU untuk pengajuan modal usaha.',
            'dokumen' => [
                0 => $ktp,
                1 => $foto,
            ],
        ])
        ->assertRedirect();

    $serviceRequest = ServiceRequest::query()->sole();
    $documents = $serviceRequest->documents()->get();

    expect($documents)->toHaveCount(2)
        ->and($documents[0]->nama_dokumen)->toBe('KTP')
        ->and($documents[0]->nama_file)->toBe('ktp-pemohon.pdf')
        ->and($documents[0]->mime_type)->toBe('application/pdf')
        ->and($documents[1]->nama_dokumen)->toBe('Foto Tempat Usaha')
        ->and($documents[1]->nama_file)->toBe('warung.png')
        ->and($documents[1]->mime_type)->toBe('image/png');

    foreach ($documents as $document) {
        Storage::disk('local')->assertExists($document->path);
    }

    $this->actingAs($resident)
        ->get(route('permohonan-saya.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan-saya/show', false)
            ->has('request.documents', 2)
            ->where('request.documents.0.nama_dokumen', 'KTP')
            ->where('request.documents.1.nama_dokumen', 'Foto Tempat Usaha')
        );

    $this->actingAs($officer)
        ->get(route('permohonan.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('permohonan/show', false)
            ->has('request.documents', 2)
            ->where('request.documents.0.nama_dokumen', 'KTP')
            ->where('request.documents.1.nama_dokumen', 'Foto Tempat Usaha')
        );
});

it('keeps document upload optional for manual staff requests while storing any provided files', function (): void {
    Storage::fake('local');

    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create([
        'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)'],
    ]);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Datang Langsung',
            'nik_pemohon' => '3204010101010099',
            'no_hp_pemohon' => '081234567890',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Berkas fisik diperiksa langsung di loket.',
        ])
        ->assertRedirect(route('permohonan.index'));

    $withoutFiles = ServiceRequest::query()->where('nik_pemohon', '3204010101010099')->sole();

    expect($withoutFiles->sumber)->toBe(RequestSource::Manual)
        ->and($withoutFiles->documents()->count())->toBe(0);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Dengan Pindaian',
            'nik_pemohon' => '3204010101010098',
            'no_hp_pemohon' => '081234567891',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Membawa fotokopi KK untuk dipindai.',
            'dokumen' => [
                1 => UploadedFile::fake()->image('kk-scan.jpg', 800, 600),
            ],
        ])
        ->assertRedirect(route('permohonan.index'));

    $withOneFile = ServiceRequest::query()->where('nik_pemohon', '3204010101010098')->sole();
    $doc = $withOneFile->documents()->sole();

    expect($doc->nama_dokumen)->toBe('Kartu Keluarga (KK)')
        ->and($doc->nama_file)->toBe('kk-scan.jpg');
    Storage::disk('local')->assertExists($doc->path);
});

it('rejects invalid optional uploads on manual staff requests', function (): void {
    Storage::fake('local');

    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create([
        'dokumen_persyaratan' => ['KTP'],
    ]);

    $this->actingAs($officer)
        ->post(route('permohonan.store'), [
            'nama_pemohon' => 'Warga Uji',
            'nik_pemohon' => '3204010101010077',
            'no_hp_pemohon' => '081234567892',
            'jenis_surat_id' => $letterType->id,
            'keterangan' => 'Uji validasi file manual.',
            'dokumen' => [
                0 => UploadedFile::fake()->create('lampiran.zip', 300, 'application/zip'),
            ],
        ])
        ->assertSessionHasErrors(['dokumen.0']);

    $this->assertDatabaseCount('permohonan', 0);
});

it('authorizes document viewing and downloading per role and ownership', function (): void {
    Storage::fake('local');

    $owner = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();
    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create();
    $head = User::factory()->kepalaDesa()->create();

    $serviceRequest = ServiceRequest::factory()->forUser($owner)->create();
    $otherRequest = ServiceRequest::factory()->forUser($otherResident)->create();

    $filePath = UploadedFile::fake()->create('ktp.pdf', 120, 'application/pdf')
        ->storeAs('permohonan/'.$serviceRequest->id, 'ktp-uuid.pdf', 'local');

    $document = RequestDocument::factory()->create([
        'permohonan_id' => $serviceRequest->id,
        'nama_dokumen' => 'KTP',
        'nama_file' => 'ktp-pemohon.pdf',
        'path' => $filePath,
        'mime_type' => 'application/pdf',
        'ukuran_byte' => 122880,
    ]);

    // Guest is redirected to login.
    $this->get(route('permohonan-saya.document.show', [$serviceRequest, $document]))->assertRedirect(route('login'));
    $this->get(route('permohonan.document.show', [$serviceRequest, $document]))->assertRedirect(route('login'));

    // Owner can view inline and download.
    $inlineResponse = $this->actingAs($owner)
        ->get(route('permohonan-saya.document.show', [$serviceRequest, $document]))
        ->assertOk();
    expect($inlineResponse->headers->get('Content-Disposition'))->toContain('inline')
        ->and($inlineResponse->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $downloadResponse = $this->actingAs($owner)
        ->get(route('permohonan-saya.document.show', [$serviceRequest, $document, 'download' => 1]))
        ->assertOk();
    expect($downloadResponse->headers->get('Content-Disposition'))->toContain('attachment');

    // Other resident cannot access owner's document.
    $this->actingAs($otherResident)
        ->get(route('permohonan-saya.document.show', [$serviceRequest, $document]))
        ->assertForbidden();

    // Resident cannot use staff route.
    $this->actingAs($owner)
        ->get(route('permohonan.document.show', [$serviceRequest, $document]))
        ->assertForbidden();

    // Staff roles can view via staff route, and cannot use resident route.
    foreach ([$admin, $officer, $head] as $staff) {
        $this->actingAs($staff)
            ->get(route('permohonan.document.show', [$serviceRequest, $document]))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('permohonan-saya.document.show', [$serviceRequest, $document]))
            ->assertForbidden();
    }

    // Mismatched request/document pair returns 404.
    $this->actingAs($admin)
        ->get(route('permohonan.document.show', [$otherRequest, $document]))
        ->assertNotFound();
});
