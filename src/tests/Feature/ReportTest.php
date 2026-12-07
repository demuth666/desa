<?php

declare(strict_types=1);

use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $attributes
 */
function reportRequest(LetterType $letterType, array $attributes): ServiceRequest
{
    return ServiceRequest::factory()->create($attributes + [
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
        'diproses_at' => null,
        'selesai_at' => null,
        'petugas_id' => null,
    ]);
}

it('shows the monthly report with aggregates and rows above the table', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu', 'is_active' => true]);
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);
    $inactiveType = LetterType::factory()->create(['nama' => 'Surat Lama', 'is_active' => false]);

    $onTime = reportRequest($letterType, [
        'nomor' => 'SD-20260301-0001',
        'nama_pemohon' => 'Sari Tepat',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
        'selesai_at' => '2026-03-01 16:00:00',
        'petugas_id' => $officer->id,
    ]);

    reportRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Telat',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $officer->id,
    ]);

    reportRequest($letterType, [
        'nomor' => 'SD-20260319-0001',
        'nama_pemohon' => 'Budi Aktif',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-19 08:00:00',
        'due_at' => '2026-03-20 20:00:00',
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $onTime->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 5,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 4,
        'komentar' => 'Pelayanan cepat dan ramah.',
    ]);

    $this->actingAs($admin)
        ->get(route('rekap.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('rekap/index', false)
            ->where('filters.periode', 'month')
            ->where('filters.start', '2026-03-01')
            ->where('filters.end', '2026-03-20')
            ->where('periodLabel', '1 Maret 2026 – 20 Maret 2026')
            ->where('summary.total', 3)
            ->where('summary.completed', 2)
            ->where('summary.received', 1)
            ->where('summary.late', 1)
            ->where('summary.on_time', 1)
            ->where('summary.survey_count', 1)
            ->where('summary.avg_survey_score', 4.33)
            ->where('requests.total', 3)
            ->where('requests.per_page', 20)
            ->where('requests.data.0.nomor', 'SD-20260319-0001')
            ->where('requests.data.0.lateness', 'within_sla')
            ->where('requests.data.0.duration_hours', null)
            ->where('requests.data.0.skor_kepuasan', null)
            ->where('requests.data.1.nomor', 'SD-20260302-0001')
            ->where('requests.data.1.lateness', 'late')
            ->where('requests.data.1.duration_hours', 28)
            ->where('requests.data.1.skor_kepuasan', null)
            ->where('requests.data.2.nomor', 'SD-20260301-0001')
            ->where('requests.data.2.lateness', 'on_time')
            ->where('requests.data.2.duration_hours', 8)
            ->where('requests.data.2.skor_kepuasan', 4.33)
            ->where('requests.data.2.petugas', 'Petugas Satu')
            ->has('letterTypes', 2)
            ->where('letterTypes.0.is_active', true)
            ->where(
                'letterTypes',
                fn (Collection $types): bool => $types->contains(
                    fn (array $type): bool => $type['id'] === $inactiveType->id && $type['is_active'] === false,
                ),
            )
            ->has('officers', 2)
            ->where('officers', fn (Collection $officers): bool => $officers->contains('id', $officer->id))
            ->has('statuses', 6)
            ->has('latenessOptions', 2)
        );
});

it('combines every report filter and keeps the summary consistent', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);
    $otherOfficer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Dua']);
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Usaha']);
    $otherType = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);

    $match = reportRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $officer->id,
    ]);

    // Each row below differs from the match in exactly one filter.
    reportRequest($letterType, [
        'nomor' => 'SD-20260303-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-03 08:00:00',
        'due_at' => '2026-03-04 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $otherOfficer->id,
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260304-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-04 08:00:00',
        'due_at' => '2026-03-05 08:00:00',
        'selesai_at' => '2026-03-04 12:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260305-0001',
        'nama_pemohon' => 'Budi Santoso',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
        'selesai_at' => '2026-03-06 12:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260306-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-06 08:00:00',
        'due_at' => '2026-03-07 08:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($otherType, [
        'nomor' => 'SD-20260307-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-07 08:00:00',
        'due_at' => '2026-03-08 08:00:00',
        'selesai_at' => '2026-03-08 12:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260311-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-11 08:00:00',
        'due_at' => '2026-03-12 08:00:00',
        'selesai_at' => '2026-03-12 12:00:00',
        'petugas_id' => $officer->id,
    ]);

    $this->actingAs($admin)
        ->get(route('rekap.index', [
            'periode' => 'custom',
            'start' => '2026-03-01',
            'end' => '2026-03-10',
            'jenis_surat_id' => $letterType->id,
            'status' => RequestStatus::Selesai->value,
            'petugas_id' => $officer->id,
            'keterlambatan' => 'terlambat',
            'q' => 'sari',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.periode', 'custom')
            ->where('filters.start', '2026-03-01')
            ->where('filters.end', '2026-03-10')
            ->where('filters.jenis_surat_id', (string) $letterType->id)
            ->where('filters.status', RequestStatus::Selesai->value)
            ->where('filters.petugas_id', (string) $officer->id)
            ->where('filters.keterlambatan', 'terlambat')
            ->where('filters.q', 'sari')
            ->where('summary.total', 1)
            ->where('summary.completed', 1)
            ->where('summary.late', 1)
            ->where('requests.total', 1)
            ->where('requests.data.0.id', $match->id)
            ->where('requests.data.0.duration_hours', 28)
            ->where('requests.data.0.lateness', 'late')
        );
});

it('limits the on-time filter to requests completed before the deadline', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();

    $onTime = reportRequest($letterType, [
        'nomor' => 'SD-20260301-0001',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
        'selesai_at' => '2026-03-02 08:00:00',
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 08:01:00',
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260319-0001',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-19 08:00:00',
        'due_at' => '2026-03-20 20:00:00',
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260305-0001',
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('rekap.index', ['keterlambatan' => 'tepat_waktu']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 1)
            ->where('summary.completed', 1)
            ->where('summary.late', 0)
            ->where('requests.total', 1)
            ->where('requests.data.0.id', $onTime->id)
            ->where('requests.data.0.lateness', 'on_time')
        );
});

it('searches the report by applicant name or request number', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();

    $sari = reportRequest($letterType, [
        'nomor' => 'SD-20260310-0001',
        'nama_pemohon' => 'Sari Wulandari',
    ]);
    reportRequest($letterType, [
        'nomor' => 'SD-20260311-0001',
        'nama_pemohon' => 'Budi Santoso',
    ]);

    $this->actingAs($admin)
        ->get(route('rekap.index', ['q' => 'sari']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nomor', $sari->nomor)
        );

    $this->actingAs($admin)
        ->get(route('rekap.index', ['q' => 'SD-20260311']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('requests.data', 1)
            ->where('requests.data.0.nama_pemohon', 'Budi Santoso')
        );

    $this->actingAs($admin)
        ->get(route('rekap.index', ['q' => '%']))
        ->assertInertia(fn (Assert $page) => $page->has('requests.data', 0));
});

it('paginates the report while keeping the active filters', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();

    ServiceRequest::factory()->count(21)->create([
        'jenis_surat_id' => $letterType->id,
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('rekap.index', ['jenis_surat_id' => $letterType->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.total', 21)
            ->where('requests.per_page', 20)
            ->has('requests.data', 20)
            ->where('requests.current_page', 1)
        );

    $this->actingAs($admin)
        ->get(route('rekap.index', [
            'jenis_surat_id' => $letterType->id,
            'page' => 2,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('requests.total', 21)
            ->has('requests.data', 1)
            ->where('requests.current_page', 2)
        );
});

it('matches the dashboard summary for the same period', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create();
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 24]);

    $completedOnTime = reportRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-02 16:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
        'selesai_at' => '2026-03-07 08:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($letterType, [
        'status' => RequestStatus::Diproses,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
        'diproses_at' => '2026-03-10 09:00:00',
        'petugas_id' => $officer->id,
    ]);
    reportRequest($letterType, [
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-08 08:00:00',
        'due_at' => '2026-03-09 08:00:00',
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $completedOnTime->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 5,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 4,
    ]);

    $rekapResponse = $this->actingAs($admin)
        ->get(route('rekap.index', [
            'periode' => 'custom',
            'start' => '2026-03-01',
            'end' => '2026-03-20',
        ]))
        ->assertOk();

    $dashboardResponse = $this->actingAs($admin)
        ->get('/dashboard?period=custom&start=2026-03-01&end=2026-03-20')
        ->assertOk();

    $rekapSummary = $rekapResponse->viewData('page')['props']['summary'];
    $dashboardSummary = $dashboardResponse->viewData('page')['props']['summary'];

    expect($rekapSummary)->toEqual($dashboardSummary)
        ->and($rekapSummary['total'])->toBe(4)
        ->and($rekapSummary['late'])->toBe(2)
        ->and($rekapSummary['survey_count'])->toBe(1)
        ->and($rekapSummary['avg_survey_score'])->toBe(4.33);
});

it('validates report filters', function (): void {
    $admin = User::factory()->admin()->create();
    $resident = User::factory()->warga()->create();

    $this->actingAs($admin)
        ->get(route('rekap.index', ['periode' => 'custom', 'start' => '2026-03-10']))
        ->assertSessionHasErrors('end');

    $this->actingAs($admin)
        ->get(route('rekap.index', [
            'periode' => 'custom',
            'start' => '10-03-2026',
            'end' => '2026-03-20',
        ]))
        ->assertSessionHasErrors('start');

    $this->actingAs($admin)
        ->get(route('rekap.index', [
            'periode' => 'custom',
            'start' => '2026-03-10',
            'end' => '2026-03-01',
        ]))
        ->assertSessionHasErrors('end');

    $this->actingAs($admin)
        ->get(route('rekap.index', ['status' => 'menunggu']))
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)
        ->get(route('rekap.index', ['keterlambatan' => 'mungkin']))
        ->assertSessionHasErrors('keterlambatan');

    $this->actingAs($admin)
        ->get(route('rekap.index', ['petugas_id' => $resident->id]))
        ->assertSessionHasErrors('petugas_id');

    $this->actingAs($admin)
        ->get(route('rekap.index', ['jenis_surat_id' => 999999]))
        ->assertSessionHasErrors('jenis_surat_id');
});
