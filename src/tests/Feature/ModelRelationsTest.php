<?php

declare(strict_types=1);

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\RequestStatusLog;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('creates the tables and columns required by the PRD', function (string $table, array $columns): void {
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'users' => ['users', [
        'id', 'name', 'email', 'password', 'role', 'nik', 'no_hp', 'alamat',
        'is_active', 'created_at', 'updated_at',
    ]],
    'jenis surat' => ['jenis_surat', [
        'id', 'kode', 'nama', 'sla_jam', 'dokumen_persyaratan', 'is_active', 'created_at', 'updated_at',
    ]],
    'permohonan' => ['permohonan', [
        'id', 'nomor', 'user_id', 'nama_pemohon', 'nik_pemohon', 'no_hp_pemohon',
        'jenis_surat_id', 'keterangan', 'status', 'sumber', 'petugas_id',
        'diterima_at', 'diproses_at', 'selesai_at', 'due_at', 'catatan',
        'created_at', 'updated_at', 'deleted_at',
    ]],
    'permohonan dokumen' => ['permohonan_dokumen', [
        'id', 'permohonan_id', 'nama_dokumen', 'nama_file', 'path',
        'mime_type', 'ukuran_byte', 'created_at', 'updated_at',
    ]],
    'permohonan status logs' => ['permohonan_status_logs', [
        'id', 'permohonan_id', 'status_dari', 'status_ke', 'diubah_oleh',
        'catatan', 'created_at',
    ]],
    'survei kepuasan' => ['survei_kepuasan', [
        'id', 'permohonan_id', 'user_id', 'rating_kecepatan', 'rating_keramahan',
        'rating_kejelasan', 'skor_rata', 'komentar', 'created_at', 'updated_at',
    ]],
]);

it('creates active residents with a unique 16 digit NIK by default', function (): void {
    $resident = User::factory()->warga()->create();
    $otherResident = User::factory()->warga()->create();

    expect($resident->nik)->toHaveLength(16)
        ->and($resident->nik)->toMatch('/^\d{16}$/')
        ->and($otherResident->nik)->not->toBe($resident->nik)
        ->and($resident->is_active)->toBeTrue()
        ->and($resident->role)->toBe(UserRole::Warga);
});

it('rejects duplicate NIK values', function (): void {
    $resident = User::factory()->warga()->create();

    expect(fn () => DB::transaction(
        fn () => User::factory()->create(['nik' => $resident->nik]),
    ))->toThrow(QueryException::class);
});

it('groups service requests under their letter type', function (): void {
    $letterType = LetterType::factory()->create([
        'sla_jam' => 24,
        'is_active' => false,
    ]);

    ServiceRequest::factory()->count(2)->create([
        'jenis_surat_id' => $letterType->id,
    ]);

    expect($letterType->serviceRequests()->count())->toBe(2)
        ->and($letterType->sla_jam)->toBe(24)
        ->and($letterType->is_active)->toBeFalse();
});

it('links a service request to its resident, letter type, and officer', function (): void {
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 48]);
    $officer = User::factory()->perangkatDesa()->create();

    $serviceRequest = ServiceRequest::factory()
        ->for($resident)
        ->create([
            'jenis_surat_id' => $letterType->id,
            'petugas_id' => $officer->id,
            'status' => RequestStatus::Diproses,
            'sumber' => RequestSource::Warga,
            'diterima_at' => '2026-01-05 08:00:00',
        ]);

    $serviceRequest->refresh()->load(['user', 'letterType', 'officer']);

    expect($serviceRequest->user->is($resident))->toBeTrue()
        ->and($serviceRequest->letterType->is($letterType))->toBeTrue()
        ->and($serviceRequest->officer->is($officer))->toBeTrue()
        ->and($serviceRequest->status)->toBe(RequestStatus::Diproses)
        ->and($serviceRequest->sumber)->toBe(RequestSource::Warga)
        ->and($serviceRequest->diterima_at->toDateTimeString())->toBe('2026-01-05 08:00:00');
});

it('gives factory requests a due date derived from the letter type SLA', function (): void {
    $letterType = LetterType::factory()->create(['sla_jam' => 72]);

    $serviceRequest = ServiceRequest::factory()->create([
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-02-10 13:30:00',
    ]);

    expect($serviceRequest->due_at->toDateTimeString())->toBe('2026-02-13 13:30:00')
        ->and($serviceRequest->nomor)->toMatch('/^SD-20260210-\d{4}$/');
});

it('rejects duplicate request numbers', function (): void {
    $serviceRequest = ServiceRequest::factory()->create();

    expect(fn () => DB::transaction(
        fn () => ServiceRequest::factory()->create(['nomor' => $serviceRequest->nomor]),
    ))->toThrow(QueryException::class);
});

it('records status changes with enums and a creation timestamp', function (): void {
    $serviceRequest = ServiceRequest::factory()->create();
    $officer = User::factory()->perangkatDesa()->create();

    $log = RequestStatusLog::factory()->create([
        'permohonan_id' => $serviceRequest->id,
        'status_dari' => RequestStatus::Diterima,
        'status_ke' => RequestStatus::Diproses,
        'diubah_oleh' => $officer->id,
        'catatan' => 'Sedang diproses.',
    ]);

    $log->refresh()->load(['serviceRequest', 'changedBy']);

    expect($serviceRequest->statusLogs()->count())->toBe(1)
        ->and($serviceRequest->statusLogs->first()->is($log))->toBeTrue()
        ->and($log->serviceRequest->is($serviceRequest))->toBeTrue()
        ->and($log->changedBy->is($officer))->toBeTrue()
        ->and($log->status_dari)->toBe(RequestStatus::Diterima)
        ->and($log->status_ke)->toBe(RequestStatus::Diproses)
        ->and($log->created_at)->not->toBeNull();
});

it('keeps factory timestamps in chronological order when the received time is overridden', function (): void {
    $serviceRequest = ServiceRequest::factory()
        ->selesai()
        ->create(['diterima_at' => '2026-03-01 09:00:00']);

    expect($serviceRequest->diproses_at->toDateTimeString())->toBe('2026-03-01 10:00:00')
        ->and($serviceRequest->selesai_at->toDateTimeString())->toBe('2026-03-01 11:00:00');
});

it('links a satisfaction survey to its completed request and resident', function (): void {
    $survey = SatisfactionSurvey::factory()->create([
        'rating_kecepatan' => 5,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 3,
    ]);

    $survey->refresh()->load(['serviceRequest', 'user']);

    expect($survey->serviceRequest)->toBeInstanceOf(ServiceRequest::class)
        ->and($survey->serviceRequest->status)->toBe(RequestStatus::Selesai)
        ->and($survey->user->role)->toBe(UserRole::Warga)
        ->and($survey->serviceRequest->user_id)->toBe($survey->user_id)
        ->and($survey->serviceRequest->satisfactionSurvey->is($survey))->toBeTrue()
        ->and((float) $survey->skor_rata)->toBe(4.0);
});

it('allows only one satisfaction survey per request', function (): void {
    $survey = SatisfactionSurvey::factory()->create();

    expect(fn () => DB::transaction(
        fn () => SatisfactionSurvey::factory()->create(['permohonan_id' => $survey->permohonan_id]),
    ))->toThrow(QueryException::class);
});

it('links residents to their requests, handled requests, and surveys', function (): void {
    $resident = User::factory()->warga()->create();
    $officer = User::factory()->perangkatDesa()->create();

    $serviceRequest = ServiceRequest::factory()
        ->for($resident)
        ->create(['petugas_id' => $officer->id]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $serviceRequest->id,
        'user_id' => $resident->id,
    ]);

    expect($resident->serviceRequests()->count())->toBe(1)
        ->and($resident->handledServiceRequests()->count())->toBe(0)
        ->and($resident->satisfactionSurveys()->count())->toBe(1)
        ->and($officer->handledServiceRequests()->count())->toBe(1);
});

it('soft deletes service requests', function (): void {
    $serviceRequest = ServiceRequest::factory()->create();

    $serviceRequest->delete();

    expect(ServiceRequest::find($serviceRequest->id))->toBeNull()
        ->and(ServiceRequest::withTrashed()->find($serviceRequest->id))->not->toBeNull();
});
