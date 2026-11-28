<?php

declare(strict_types=1);

use App\Actions\CreateServiceRequest;
use App\Actions\ImportServiceRequests;
use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Import\ImportPreview;
use App\Services\Import\ImportRow;
use App\Services\Import\ImportRowState;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use RuntimeException;

/**
 * @return list<string>
 */
function importColumns(): array
{
    return [
        'nama_pemohon',
        'nik_pemohon',
        'no_hp',
        'kode_jenis_surat',
        'diterima_at',
        'status',
        'diproses_at',
        'selesai_at',
        'keterangan',
        'catatan',
    ];
}

/**
 * @param  list<string>  $values
 */
function importCsvRow(array $values): string
{
    return implode(',', array_map(
        static fn (string $value): string => '"'.str_replace('"', '""', $value).'"',
        $values,
    ));
}

/**
 * @param  list<list<string>>  $rows
 * @param  list<string>|null  $columns
 */
function importCsvFile(array $rows, ?array $columns = null): UploadedFile
{
    $lines = [importCsvRow($columns ?? importColumns())];

    foreach ($rows as $row) {
        $lines[] = importCsvRow($row);
    }

    return UploadedFile::fake()->createWithContent('impor-permohonan.csv', implode("\n", $lines)."\n");
}

/**
 * @return list<string>
 */
function importValidRow(): array
{
    return [
        'Sari Wulandari',
        '3204010101010001',
        '081200000001',
        'DOMISILI',
        '2026-03-01 08:00:00',
        'selesai',
        '2026-03-01 09:00:00',
        '2026-03-01 16:00:00',
        'Untuk keperluan administrasi',
        '',
    ];
}

function importSeedLetterType(): LetterType
{
    return LetterType::factory()->create([
        'kode' => 'DOMISILI',
        'nama' => 'Surat Keterangan Domisili',
        'sla_jam' => 24,
    ]);
}

it('downloads a csv template with every import column', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('impor.template'));

    $response->assertOk()->assertDownload('templat-impor-permohonan.csv');

    $content = file_get_contents($response->getFile()->getPathname());

    foreach (importColumns() as $column) {
        expect($content)->toContain($column);
    }
});

it('previews every row and flags importable, invalid, and duplicate rows without saving', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $officer = User::factory()->perangkatDesa()->create();
    $letterType = importSeedLetterType();

    $existing = ServiceRequest::factory()->create([
        'nik_pemohon' => '3204010101010009',
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-03-01 08:00:00',
    ]);

    $valid = importValidRow();
    $duplicateInFile = $valid;

    $file = importCsvFile([
        $valid,
        ['Budi Santoso', '123', '081200000002', 'DOMISILI', '2026-03-02 08:00:00', 'selesai', '2026-03-02 09:00:00', '2026-03-02 10:00:00', 'Keterangan', ''],
        ['Sari Lama', '3204010101010009', '081200000003', 'DOMISILI', '2026-03-01 08:00:00', 'selesai', '2026-03-01 09:00:00', '2026-03-01 10:00:00', 'Keterangan', ''],
        ['Sari Urutan', '3204010101010003', '081200000004', 'DOMISILI', '2026-03-03 10:00:00', 'selesai', '', '2026-03-03 09:00:00', 'Keterangan', ''],
        $duplicateInFile,
    ]);

    $this->actingAs($officer)
        ->post(route('impor.preview'), ['file' => $file])
        ->assertRedirect(route('impor.index'));

    $this->get(route('impor.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('impor/index', false)
            ->where('preview.file_name', 'impor-permohonan.csv')
            ->where('preview.total', 5)
            ->where('preview.valid', 1)
            ->where('preview.invalid', 2)
            ->where('preview.duplicate', 2)
            ->where('preview.rows.0.line', 2)
            ->where('preview.rows.0.state', 'valid')
            ->where('preview.rows.0.nik', '3204********0001')
            ->where('preview.rows.0.jenis_surat', 'Surat Keterangan Domisili')
            ->where('preview.rows.1.state', 'invalid')
            ->where('preview.rows.1.errors.0', 'NIK harus terdiri dari 16 digit angka.')
            ->where('preview.rows.2.state', 'duplicate')
            ->where('preview.rows.2.errors.0', 'Sudah ada permohonan dengan NIK, jenis surat, dan waktu diterima yang sama.')
            ->where('preview.rows.3.state', 'invalid')
            ->where('preview.rows.3.errors.0', 'Waktu selesai tidak boleh sebelum waktu diterima.')
            ->where('preview.rows.4.state', 'duplicate')
            ->where('preview.rows.4.errors.0', 'Baris ini sama dengan baris sebelumnya (NIK, jenis surat, dan waktu diterima).')
        );

    expect(ServiceRequest::query()->count())->toBe(1)
        ->and($existing->fresh()->sumber)->toBe(RequestSource::Manual);
});

it('imports only valid rows and records historical status logs', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $resident = User::factory()->warga()->create([
        'name' => 'Sari Wulandari',
        'nik' => '3204010101010001',
    ]);
    importSeedLetterType();

    $valid = importValidRow();
    $duplicateInFile = $valid;

    $file = importCsvFile([
        $valid,
        $duplicateInFile,
        ['Budi Santoso', '123', '081200000002', 'DOMISILI', '2026-03-02 08:00:00', 'selesai', '2026-03-02 09:00:00', '2026-03-02 10:00:00', 'Keterangan', ''],
    ]);

    $this->actingAs($admin)
        ->post(route('impor.preview'), ['file' => $file])
        ->assertRedirect(route('impor.index'));

    $this->post(route('impor.store'))
        ->assertRedirect(route('impor.index'));

    $imported = ServiceRequest::query()->where('nik_pemohon', '3204010101010001')->sole();

    expect($imported->sumber)->toBe(RequestSource::Import)
        ->and($imported->status)->toBe(RequestStatus::Selesai)
        ->and($imported->user_id)->toBe($resident->id)
        ->and($imported->nama_pemohon)->toBe('Sari Wulandari')
        ->and($imported->diterima_at->toDateTimeString())->toBe('2026-03-01 08:00:00')
        ->and($imported->diproses_at?->toDateTimeString())->toBe('2026-03-01 09:00:00')
        ->and($imported->selesai_at?->toDateTimeString())->toBe('2026-03-01 16:00:00')
        ->and($imported->due_at->toDateTimeString())->toBe('2026-03-02 08:00:00')
        ->and($imported->keterangan)->toBe('Untuk keperluan administrasi')
        ->and($imported->nomor)->toBe('SD-20260301-0001');

    $logs = $imported->statusLogs()->orderBy('id')->get();

    expect($logs)->toHaveCount(3)
        ->and($logs[0]->status_ke)->toBe(RequestStatus::Diterima)
        ->and($logs[0]->created_at?->toDateTimeString())->toBe('2026-03-01 08:00:00')
        ->and($logs[1]->status_ke)->toBe(RequestStatus::Diproses)
        ->and($logs[1]->created_at?->toDateTimeString())->toBe('2026-03-01 09:00:00')
        ->and($logs[2]->status_ke)->toBe(RequestStatus::Selesai)
        ->and($logs[2]->created_at?->toDateTimeString())->toBe('2026-03-01 16:00:00')
        ->and($logs[2]->changedBy->is($admin))->toBeTrue();

    expect(ServiceRequest::query()->count())->toBe(1);

    $this->get(route('impor.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.imported', 1)
            ->where('result.skipped', 1)
            ->where('result.failed', 1)
            ->where('result.total', 3)
            ->where('result.failed_rows_total', 2)
            ->where('result.failed_rows.0.line', 3)
            ->where('result.failed_rows.0.state', 'duplicate')
            ->where('result.failed_rows.1.line', 4)
            ->where('result.failed_rows.1.state', 'invalid')
            ->whereNot('result.failure_report_url', null)
        );
});

it('downloads the failed rows report and limits it to the importing user', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    importSeedLetterType();

    $file = importCsvFile([
        importValidRow(),
        ['Budi Santoso', '123', '081200000002', 'DOMISILI', '2026-03-02 08:00:00', 'selesai', '2026-03-02 09:00:00', '2026-03-02 10:00:00', 'Keterangan', ''],
    ]);

    $this->actingAs($admin)
        ->post(route('impor.preview'), ['file' => $file])
        ->assertRedirect(route('impor.index'));

    $this->post(route('impor.store'))->assertRedirect(route('impor.index'));

    $page = $this->get(route('impor.index'))->viewData('page');
    $url = $page['props']['result']['failure_report_url'];

    expect($url)->toBeString();

    $response = $this->get($url);

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $response->assertDownload('laporan-gagal-impor-20260320-120000.csv');

    $content = $response->getContent();

    expect($content)
        ->toContain('Budi Santoso')
        ->toContain('NIK harus terdiri dari 16 digit angka.');

    $this->actingAs($otherAdmin)->get($url)->assertNotFound();
    $this->get(route('impor.failure-report', ['token' => 'tidak-ada']))->assertNotFound();
});

it('does not duplicate rows when the same file is imported twice', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    importSeedLetterType();

    $this->actingAs($admin)->post(route('impor.preview'), ['file' => importCsvFile([importValidRow()])]);
    $this->post(route('impor.store'))->assertRedirect(route('impor.index'));

    expect(ServiceRequest::query()->count())->toBe(1);

    $this->post(route('impor.preview'), ['file' => importCsvFile([importValidRow()])])
        ->assertRedirect(route('impor.index'));

    $this->post(route('impor.store'))->assertRedirect(route('impor.index'));

    expect(ServiceRequest::query()->count())->toBe(1);

    $this->get(route('impor.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.imported', 0)
            ->where('result.skipped', 1)
            ->where('result.failed', 0)
            ->where('result.failed_rows.0.state', 'duplicate')
        );
});

it('validates chronology and status-specific timestamps per row', function (array $row, string $message): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    importSeedLetterType();

    $this->actingAs($admin)
        ->post(route('impor.preview'), ['file' => importCsvFile([$row])])
        ->assertRedirect(route('impor.index'));

    $this->get(route('impor.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('preview.invalid', 1)
            ->where('preview.valid', 0)
            ->where('preview.rows.0.errors', fn ($errors): bool => $errors->contains($message))
        );
})->with([
    'selesai sebelum diterima' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 10:00:00', 'selesai', '', '2026-03-03 09:00:00', '', ''],
        'Waktu selesai tidak boleh sebelum waktu diterima.',
    ],
    'diproses sebelum diterima' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 10:00:00', 'diproses', '2026-03-03 09:00:00', '', '', ''],
        'Waktu diproses tidak boleh sebelum waktu diterima.',
    ],
    'diproses setelah selesai' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'selesai', '2026-03-03 17:00:00', '2026-03-03 16:00:00', '', ''],
        'Waktu diproses tidak boleh setelah waktu selesai.',
    ],
    'diproses tanpa waktu' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'diproses', '', '', '', ''],
        'Waktu diproses wajib diisi untuk status diproses.',
    ],
    'selesai tanpa waktu' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'selesai', '', '', '', ''],
        'Waktu selesai wajib diisi untuk status selesai.',
    ],
    'diterima dengan waktu diproses' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'diterima', '2026-03-03 09:00:00', '', '', ''],
        'Status diterima tidak boleh memiliki waktu diproses.',
    ],
    'ditolak tanpa catatan' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'ditolak', '', '', '', ''],
        'Catatan wajib diisi untuk status ditolak.',
    ],
    'kode jenis surat tidak dikenal' => [
        ['Sari', '3204010101010001', '0812', 'TIDAK_ADA', '2026-03-03 08:00:00', 'diterima', '', '', '', ''],
        'Kode jenis surat "TIDAK_ADA" tidak dikenal.',
    ],
    'format waktu salah' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '03/03/2026', 'diterima', '', '', '', ''],
        'Waktu diterima tidak valid. Gunakan format YYYY-MM-DD HH:MM:SS.',
    ],
    'waktu diterima di masa depan' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2099-03-03 08:00:00', 'diterima', '', '', '', ''],
        'Waktu diterima tidak boleh di masa depan.',
    ],
    'waktu diproses di masa depan' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'diproses', '2099-03-03 09:00:00', '', '', ''],
        'Waktu diproses tidak boleh di masa depan.',
    ],
    'waktu selesai di masa depan' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'selesai', '2026-03-03 09:00:00', '2099-03-03 10:00:00', '', ''],
        'Waktu selesai tidak boleh di masa depan.',
    ],
    'status tidak dikenal' => [
        ['Sari', '3204010101010001', '0812', 'DOMISILI', '2026-03-03 08:00:00', 'menunggu', '', '', '', ''],
        'Status "menunggu" tidak dikenal. Gunakan salah satu: diterima, diproses, selesai, ditolak, dibatalkan.',
    ],
]);

it('imports a rejected row with its note and a finalized timeline', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    importSeedLetterType();

    $row = [
        'Budi Santoso',
        '3204010101010002',
        '081200000002',
        'DOMISILI',
        '2026-03-02 08:00:00',
        'ditolak',
        '2026-03-02 09:00:00',
        '',
        'Keterangan permohonan',
        'Dokumen persyaratan tidak lengkap.',
    ];

    $this->actingAs($admin)->post(route('impor.preview'), ['file' => importCsvFile([$row])]);
    $this->post(route('impor.store'))->assertRedirect(route('impor.index'));

    $imported = ServiceRequest::query()->where('nik_pemohon', '3204010101010002')->sole();
    $logs = $imported->statusLogs()->orderBy('id')->get();

    expect($imported->status)->toBe(RequestStatus::Ditolak)
        ->and($imported->catatan)->toBe('Dokumen persyaratan tidak lengkap.')
        ->and($imported->diproses_at?->toDateTimeString())->toBe('2026-03-02 09:00:00')
        ->and($imported->selesai_at)->toBeNull()
        ->and($logs)->toHaveCount(3)
        ->and($logs[2]->status_ke)->toBe(RequestStatus::Ditolak)
        ->and($logs[2]->catatan)->toBe('Dokumen persyaratan tidak lengkap.')
        ->and($logs[2]->created_at?->toDateTimeString())->toBe('2026-03-02 09:00:00');
});

it('fills a missing processing time for completed rows so the timeline stays valid', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    importSeedLetterType();

    $row = [
        'Sari Wulandari',
        '3204010101010001',
        '081200000001',
        'DOMISILI',
        '2026-03-01 08:00:00',
        'selesai',
        '',
        '2026-03-01 16:00:00',
        'Keterangan',
        '',
    ];

    $this->actingAs($admin)->post(route('impor.preview'), ['file' => importCsvFile([$row])]);
    $this->post(route('impor.store'))->assertRedirect(route('impor.index'));

    $imported = ServiceRequest::query()->sole();
    $logs = $imported->statusLogs()->orderBy('id')->get();

    expect($imported->diproses_at?->toDateTimeString())->toBe('2026-03-01 08:00:00')
        ->and($logs)->toHaveCount(3)
        ->and($logs[1]->status_ke)->toBe(RequestStatus::Diproses)
        ->and($logs[1]->created_at?->toDateTimeString())->toBe('2026-03-01 08:00:00');
});

it('reports a file level error when a required header is missing', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $columns = importColumns();
    $columns = array_values(array_diff($columns, ['nik_pemohon']));

    $this->actingAs($admin)
        ->post(route('impor.preview'), ['file' => importCsvFile([['Sari', '0812', 'DOMISILI', '2026-03-01 08:00:00', 'diterima', '', '', '', '']], $columns)])
        ->assertRedirect(route('impor.index'));

    $this->get(route('impor.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('preview', null)
            ->where('fileError', fn (string $error): bool => str_contains($error, 'nik_pemohon'))
        );

    $this->post(route('impor.store'))
        ->assertRedirect(route('impor.index'))
        ->assertSessionHas('error');
});

it('asks for a new upload when no file is waiting for confirmation', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('impor.store'))
        ->assertRedirect(route('impor.index'))
        ->assertSessionHas('error', 'Tidak ada berkas yang siap diimpor. Unggah berkas terlebih dahulu.');
});

it('counts an unexpected storage failure exactly once', function (): void {
    $actor = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create(['kode' => 'DOMISILI']);

    $row = new ImportRow(
        line: 2,
        raw: [
            'nama_pemohon' => 'Sari Wulandari',
            'nik_pemohon' => '3204010101010001',
            'no_hp' => '081200000001',
            'kode_jenis_surat' => 'DOMISILI',
            'diterima_at' => '2026-03-01 08:00:00',
            'status' => 'diterima',
            'diproses_at' => '',
            'selesai_at' => '',
            'keterangan' => 'Keterangan',
            'catatan' => '',
        ],
        namaPemohon: 'Sari Wulandari',
        nikPemohon: '3204010101010001',
        noHpPemohon: '081200000001',
        kodeJenisSurat: 'DOMISILI',
        letterType: $letterType,
        diterimaAt: CarbonImmutable::parse('2026-03-01 08:00:00'),
        status: RequestStatus::Diterima,
        diprosesAt: null,
        selesaiAt: null,
        keterangan: 'Keterangan',
        catatan: null,
    );

    $preview = new ImportPreview([$row], [], 'impor.csv');

    $createServiceRequest = Mockery::mock(CreateServiceRequest::class);
    $createServiceRequest->shouldReceive('handle')->once()->andThrow(new RuntimeException('Database unavailable'));

    $outcome = (new ImportServiceRequests($createServiceRequest))->handle($preview, $actor);

    expect($outcome->imported)->toBe(0)
        ->and($outcome->skipped)->toBe(0)
        ->and($outcome->failed)->toBe(1)
        ->and($outcome->failures)->toHaveCount(1)
        ->and($outcome->failures[0]->line)->toBe(2)
        ->and($outcome->failures[0]->state())->toBe(ImportRowState::Invalid);
});

it('forbids roles outside admin and village staff', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('impor.template'))->assertForbidden();
    $this->actingAs($user)->post(route('impor.preview'), ['file' => importCsvFile([importValidRow()])])->assertForbidden();
    $this->actingAs($user)->post(route('impor.store'))->assertForbidden();
})->with([
    UserRole::KepalaDesa,
    UserRole::Warga,
]);
