<?php

declare(strict_types=1);

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\MetricsFilter;
use App\Services\MetricsService;
use Carbon\CarbonImmutable;

/**
 * Build a request with explicit timestamps so indicator tests never depend on
 * the factory's relative dates.
 *
 * @param  array<string, mixed>  $attributes
 */
function metricsRequest(LetterType $letterType, array $attributes): ServiceRequest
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

it('computes every summary indicator for a controlled period', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-15 12:00:00'));

    $letterType = LetterType::factory()->create(['nama' => 'Surat Uji', 'sla_jam' => 24]);

    // Completed on time, 8 hours after it was received.
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
        'selesai_at' => '2026-03-01 16:00:00',
    ]);

    // Completed late, 28 hours after it was received.
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
    ]);

    // Completed exactly at due_at, 24 hours after it was received.
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-03 08:00:00',
        'due_at' => '2026-03-04 08:00:00',
        'selesai_at' => '2026-03-04 08:00:00',
    ]);

    // Still being processed and already past its due_at.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diproses,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
        'diproses_at' => '2026-03-10 09:00:00',
    ]);

    // Two hours left from a 24-hour SLA, so it is nearly late.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-14 14:00:00',
        'due_at' => '2026-03-15 14:00:00',
    ]);

    // Twenty hours left, comfortably inside the SLA.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-15 08:00:00',
        'due_at' => '2026-03-16 08:00:00',
    ]);

    // Final states still count in the total but never in duration or lateness.
    metricsRequest($letterType, [
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Dibatalkan,
        'diterima_at' => '2026-03-06 08:00:00',
        'due_at' => '2026-03-07 08:00:00',
    ]);

    $summary = app(MetricsService::class)->summary(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    ));

    expect($summary)->toMatchArray([
        'total' => 8,
        'completed' => 3,
        'processing' => 1,
        'received' => 2,
        'rejected' => 1,
        'cancelled' => 1,
        'active' => 3,
        'late' => 2,
        'near_late' => 1,
        'on_time' => 2,
        'completion_rate' => 42.86,
        'on_time_rate' => 66.67,
        'avg_duration_hours' => 20.0,
        'median_duration_hours' => 24.0,
        'max_duration_hours' => 28.0,
    ]);

    expect($summary['duration_count'])->toBe(3);
});

it('applies the period, letter type, officer, and status filters together', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 10:00:00'));

    $letterTypeA = LetterType::factory()->create(['kode' => 'A', 'nama' => 'Surat A', 'sla_jam' => 24]);
    $letterTypeB = LetterType::factory()->create(['kode' => 'B', 'nama' => 'Surat B', 'sla_jam' => 48]);
    $officerOne = User::factory()->perangkatDesa()->create();
    $officerTwo = User::factory()->perangkatDesa()->create();

    metricsRequest($letterTypeA, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-01 00:00:00',
        'due_at' => '2026-03-02 00:00:00',
        'petugas_id' => $officerOne->id,
    ]);
    metricsRequest($letterTypeA, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-31 23:59:59',
        'due_at' => '2026-04-01 23:59:59',
        'selesai_at' => '2026-03-31 23:59:59',
        'petugas_id' => $officerOne->id,
    ]);
    metricsRequest($letterTypeB, [
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-10 09:00:00',
        'due_at' => '2026-03-12 09:00:00',
        'petugas_id' => $officerTwo->id,
    ]);
    metricsRequest($letterTypeA, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-02-28 23:59:59',
        'due_at' => '2026-03-01 23:59:59',
        'petugas_id' => $officerTwo->id,
    ]);

    $service = app(MetricsService::class);
    $period = [CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31')];

    expect($service->summary(new MetricsFilter(...$period))['total'])->toBe(3)
        ->and($service->summary(new MetricsFilter(...$period, letterTypeId: $letterTypeA->id))['total'])->toBe(2)
        ->and($service->summary(new MetricsFilter(...$period, letterTypeId: $letterTypeB->id))['total'])->toBe(1)
        ->and($service->summary(new MetricsFilter(...$period, officerId: $officerOne->id))['total'])->toBe(2)
        ->and($service->summary(new MetricsFilter(...$period, officerId: $officerTwo->id))['total'])->toBe(1)
        ->and($service->summary(new MetricsFilter(...$period, status: RequestStatus::Selesai))['total'])->toBe(1)
        ->and($service->summary(new MetricsFilter(...$period, status: RequestStatus::Ditolak))['total'])->toBe(1)
        ->and($service->summary(new MetricsFilter(
            ...$period,
            letterTypeId: $letterTypeA->id,
            officerId: $officerOne->id,
            status: RequestStatus::Diterima,
        ))['total'])->toBe(1);
});

it('treats due_at as the exact lateness boundary', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00'));

    $letterType = LetterType::factory()->create(['nama' => 'Surat Uji', 'sla_jam' => 24]);

    // Finished exactly at due_at: still on time.
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-09 10:00:00',
        'due_at' => '2026-03-10 10:00:00',
        'selesai_at' => '2026-03-10 10:00:00',
    ]);
    // Finished one second after due_at: late.
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-09 10:00:00',
        'due_at' => '2026-03-10 10:00:00',
        'selesai_at' => '2026-03-10 10:00:01',
    ]);
    // Active exactly at due_at: not late, but no time left so nearly late.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-09 10:00:00',
        'due_at' => '2026-03-10 10:00:00',
    ]);
    // Active one second past due_at: late.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diproses,
        'diterima_at' => '2026-03-09 09:59:59',
        'due_at' => '2026-03-10 09:59:59',
        'diproses_at' => '2026-03-09 10:00:00',
    ]);
    // Exactly 25 percent of the SLA remains: not nearly late yet.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-09 16:00:00',
        'due_at' => '2026-03-10 16:00:00',
    ]);
    // One second less than 25 percent remains: nearly late.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-09 15:59:59',
        'due_at' => '2026-03-10 15:59:59',
    ]);
    // Rejected and cancelled requests never enter the lateness indicators.
    metricsRequest($letterType, [
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Dibatalkan,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
    ]);

    $summary = app(MetricsService::class)->summary(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    ));

    expect($summary['completed'])->toBe(2)
        ->and($summary['late'])->toBe(2)
        ->and($summary['near_late'])->toBe(2)
        ->and($summary['on_time'])->toBe(1)
        ->and($summary['on_time_rate'])->toBe(50.0);
});

it('uses the SLA captured on the request, not the current letter type SLA', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['nama' => 'Surat Uji', 'sla_jam' => 24]);

    // 14 hours remain from the 24-hour snapshot: outside the 25% threshold.
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-20 02:00:00',
        'due_at' => '2026-03-21 02:00:00',
    ]);

    // Changing today's SLA must not rewrite the snapshot on existing rows.
    $letterType->update(['sla_jam' => 72]);

    $summary = app(MetricsService::class)->summary(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    ));

    expect($summary['near_late'])->toBe(0);
});

it('returns zeroed indicators when the period has no requests', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-15 12:00:00'));

    $summary = app(MetricsService::class)->summary(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    ));

    expect($summary)->toMatchArray([
        'total' => 0,
        'completed' => 0,
        'active' => 0,
        'late' => 0,
        'near_late' => 0,
        'completion_rate' => 0.0,
        'on_time_rate' => 0.0,
        'duration_count' => 0,
        'avg_duration_hours' => 0.0,
        'median_duration_hours' => 0.0,
        'max_duration_hours' => 0.0,
    ]);
});

it('breaks down all statuses in enum order, including empty ones', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['sla_jam' => 24]);

    foreach (['2026-03-02', '2026-03-03', '2026-03-04'] as $date) {
        metricsRequest($letterType, [
            'status' => RequestStatus::Selesai,
            'diterima_at' => $date.' 08:00:00',
            'due_at' => $date.' 20:00:00',
            'selesai_at' => $date.' 12:00:00',
        ]);
    }

    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-06 08:00:00',
        'due_at' => '2026-03-07 08:00:00',
    ]);

    $breakdown = app(MetricsService::class)->statusBreakdown(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    ));

    expect(array_column($breakdown, 'status'))->toBe([
        RequestStatus::Diterima->value,
        RequestStatus::Diproses->value,
        RequestStatus::PerluRevisi->value,
        RequestStatus::Selesai->value,
        RequestStatus::Ditolak->value,
        RequestStatus::Dibatalkan->value,
    ])->and(array_column($breakdown, 'count'))->toBe([1, 0, 0, 3, 1, 0])
        ->and($breakdown[3]['label'])->toBe('Selesai');
});

it('aggregates totals, completions, and lateness per letter type', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $typeA = LetterType::factory()->create(['kode' => 'A', 'nama' => 'Surat A', 'sla_jam' => 24]);
    $typeB = LetterType::factory()->create(['kode' => 'B', 'nama' => 'Surat B', 'sla_jam' => 48]);
    $typeC = LetterType::factory()->create(['kode' => 'C', 'nama' => 'Surat C', 'sla_jam' => 24]);

    metricsRequest($typeA, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-02 16:00:00',
    ]);
    metricsRequest($typeA, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-03 08:00:00',
        'due_at' => '2026-03-04 08:00:00',
        'selesai_at' => '2026-03-04 12:00:00',
    ]);
    metricsRequest($typeA, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
    ]);
    metricsRequest($typeB, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-20 09:00:00',
        'due_at' => '2026-03-22 09:00:00',
    ]);

    $service = app(MetricsService::class);
    $filter = new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    );

    $types = collect($service->byLetterType($filter))->keyBy('letter_type_id');

    expect($types)->toHaveCount(3)
        ->and($types[$typeA->id])->toMatchArray([
            'kode' => 'A',
            'nama' => 'Surat A',
            'total' => 3,
            'completed' => 2,
            'late' => 2,
        ])
        ->and($types[$typeB->id])->toMatchArray([
            'total' => 1,
            'completed' => 0,
            'late' => 0,
        ])
        ->and($types[$typeC->id])->toMatchArray([
            'total' => 0,
            'completed' => 0,
            'late' => 0,
        ])
        ->and(array_column($service->byLetterType($filter), 'kode'))->toBe(['A', 'B', 'C']);

    $onlyB = $service->byLetterType(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
        letterTypeId: $typeB->id,
    ));

    expect($onlyB)->toHaveCount(1)
        ->and($onlyB[0]['letter_type_id'])->toBe($typeB->id)
        ->and($onlyB[0]['total'])->toBe(1);
});

it('aggregates handled requests, durations, and lateness per officer', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['sla_jam' => 24]);
    $officerOne = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);
    $officerTwo = User::factory()->admin()->create(['name' => 'Petugas Dua']);
    $officerThree = User::factory()->perangkatDesa()->create(['name' => 'Petugas Tiga']);

    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
        'selesai_at' => '2026-03-01 12:00:00',
        'petugas_id' => $officerOne->id,
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-02 16:00:00',
        'petugas_id' => $officerOne->id,
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
        'petugas_id' => $officerOne->id,
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-03 08:00:00',
        'due_at' => '2026-03-04 08:00:00',
        'selesai_at' => '2026-03-04 14:00:00',
        'petugas_id' => $officerTwo->id,
    ]);
    metricsRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-20 08:00:00',
        'due_at' => '2026-03-21 08:00:00',
        'petugas_id' => $officerTwo->id,
    ]);

    $service = app(MetricsService::class);
    $filter = new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    );

    $officers = collect($service->byOfficer($filter))->keyBy('officer_id');

    expect($officers)->toHaveCount(2)
        ->and($officers[$officerOne->id])->toMatchArray([
            'name' => 'Petugas Satu',
            'role' => 'perangkat_desa',
            'role_label' => 'Perangkat Desa',
            'handled' => 3,
            'completed' => 2,
            'late' => 1,
            'avg_duration_hours' => 6.0,
        ])
        ->and($officers[$officerTwo->id])->toMatchArray([
            'name' => 'Petugas Dua',
            'role' => 'admin',
            'role_label' => 'Admin',
            'handled' => 2,
            'completed' => 1,
            'late' => 1,
            'avg_duration_hours' => 30.0,
        ])
        ->and($officers->has($officerThree->id))->toBeFalse()
        ->and(array_column($service->byOfficer($filter), 'officer_id'))->toBe([$officerOne->id, $officerTwo->id]);

    $onlyTwo = $service->byOfficer(new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
        officerId: $officerTwo->id,
    ));

    expect($onlyTwo)->toHaveCount(1)
        ->and($onlyTwo[0]['officer_id'])->toBe($officerTwo->id)
        ->and($onlyTwo[0]['handled'])->toBe(2);
});

it('lists late, nearly late, and actionable requests in deadline order', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['nama' => 'Surat Uji', 'sla_jam' => 24]);
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);

    metricsRequest($letterType, [
        'nomor' => 'SD-20260317-0001',
        'nama_pemohon' => 'Terlambat A',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-17 08:00:00',
        'due_at' => '2026-03-18 08:00:00',
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260318-0001',
        'nama_pemohon' => 'Terlambat B',
        'status' => RequestStatus::Diproses,
        'diterima_at' => '2026-03-18 08:00:00',
        'due_at' => '2026-03-19 08:00:00',
        'diproses_at' => '2026-03-18 09:00:00',
        'petugas_id' => $officer->id,
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260314-0001',
        'nama_pemohon' => 'Selesai Telat',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-14 08:00:00',
        'due_at' => '2026-03-15 08:00:00',
        'selesai_at' => '2026-03-16 08:00:00',
        'petugas_id' => $officer->id,
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260319-0002',
        'nama_pemohon' => 'Tepat Batas',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-19 12:00:00',
        'due_at' => '2026-03-20 12:00:00',
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260319-0001',
        'nama_pemohon' => 'Hampir A',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-19 14:00:00',
        'due_at' => '2026-03-20 14:00:00',
        'petugas_id' => $officer->id,
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260320-0001',
        'nama_pemohon' => 'Masih Aman',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-20 12:00:00',
        'due_at' => '2026-03-21 12:00:00',
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260309-0001',
        'nama_pemohon' => 'Ditolak',
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-09 08:00:00',
        'due_at' => '2026-03-10 08:00:00',
    ]);
    metricsRequest($letterType, [
        'nomor' => 'SD-20260309-0002',
        'nama_pemohon' => 'Dibatalkan',
        'status' => RequestStatus::Dibatalkan,
        'diterima_at' => '2026-03-09 08:00:00',
        'due_at' => '2026-03-10 08:00:00',
    ]);

    $service = app(MetricsService::class);
    $filter = new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    );

    $late = $service->lateRequests($filter);
    $near = $service->nearLateRequests($filter);
    $attention = $service->attentionRequests($filter);

    expect(array_column($late, 'nama_pemohon'))->toBe(['Selesai Telat', 'Terlambat A', 'Terlambat B'])
        ->and(collect($late)->keyBy('nama_pemohon')['Terlambat A'])->toMatchArray([
            'nomor' => 'SD-20260317-0001',
            'jenis_surat' => 'Surat Uji',
            'status' => RequestStatus::Diterima->value,
            'status_label' => 'Diterima',
            'late' => true,
            'near_late' => false,
            'hours_remaining' => -52.0,
            'petugas' => null,
        ])
        ->and(collect($late)->keyBy('nama_pemohon')['Selesai Telat']['status'])->toBe(RequestStatus::Selesai->value)
        ->and(collect($late)->keyBy('nama_pemohon')['Selesai Telat']['late'])->toBeTrue()
        ->and(array_column($near, 'nama_pemohon'))->toBe(['Tepat Batas', 'Hampir A'])
        ->and($near[0])->toMatchArray([
            'late' => false,
            'near_late' => true,
            'hours_remaining' => 0.0,
        ])
        ->and($near[1]['hours_remaining'])->toBe(2.0)
        ->and($near[1]['petugas'])->toBe('Petugas Satu')
        ->and(array_column($attention, 'nama_pemohon'))->toBe(['Terlambat A', 'Terlambat B', 'Tepat Batas', 'Hampir A'])
        ->and($attention)->toHaveCount(4)
        ->and(array_column($service->attentionRequests($filter, 2), 'nama_pemohon'))->toBe(['Terlambat A', 'Terlambat B']);
});

it('applies search and lateness filters to indicators and report rows', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['nama' => 'Surat Uji', 'sla_jam' => 24]);
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);

    $onTime = metricsRequest($letterType, [
        'nomor' => 'SD-20260301-0001',
        'nama_pemohon' => 'Sari Tepat',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-01 08:00:00',
        'due_at' => '2026-03-02 08:00:00',
        'selesai_at' => '2026-03-01 16:00:00',
        'petugas_id' => $officer->id,
    ]);

    $lateCompleted = metricsRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Telat',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $officer->id,
    ]);

    metricsRequest($letterType, [
        'nomor' => 'SD-20260310-0001',
        'nama_pemohon' => 'Budi Telat',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
    ]);

    metricsRequest($letterType, [
        'nomor' => 'SD-20260319-0001',
        'nama_pemohon' => 'Sari Aktif',
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-19 08:00:00',
        'due_at' => '2026-03-20 20:00:00',
    ]);

    metricsRequest($letterType, [
        'nomor' => 'SD-20260305-0001',
        'nama_pemohon' => 'Sari Ditolak',
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
    ]);

    metricsRequest($letterType, [
        'nomor' => 'SD-20260306-0001',
        'nama_pemohon' => 'Budi Batal',
        'status' => RequestStatus::Dibatalkan,
        'diterima_at' => '2026-03-06 08:00:00',
        'due_at' => '2026-03-07 08:00:00',
    ]);

    $service = app(MetricsService::class);
    $period = [CarbonImmutable::parse('2026-03-01'), CarbonImmutable::parse('2026-03-31')];

    $searched = $service->summary(new MetricsFilter(...$period, search: 'sari'));

    expect($searched)->toMatchArray([
        'total' => 4,
        'completed' => 2,
        'late' => 1,
    ]);

    $late = $service->summary(new MetricsFilter(...$period, lateness: LatenessFilter::Late));
    $onTimeSummary = $service->summary(new MetricsFilter(...$period, lateness: LatenessFilter::OnTime));

    expect($late)->toMatchArray([
        'total' => 2,
        'completed' => 1,
        'late' => 2,
        'on_time' => 0,
        'on_time_rate' => 0.0,
    ])->and($onTimeSummary)->toMatchArray([
        'total' => 1,
        'completed' => 1,
        'late' => 0,
        'on_time' => 1,
        'on_time_rate' => 100.0,
    ]);

    $combined = $service->summary(new MetricsFilter(
        ...$period,
        search: 'sari',
        lateness: LatenessFilter::Late,
    ));

    expect($combined['total'])->toBe(1)
        ->and($combined['completed'])->toBe(1);

    $rows = $service->reportRows(new MetricsFilter(...$period, search: 'sari'));

    expect($rows->total())->toBe(4)
        ->and($rows->perPage())->toBe(20)
        ->and($rows->first())->toMatchArray([
            'nomor' => 'SD-20260319-0001',
            'lateness' => 'within_sla',
            'duration_hours' => null,
        ]);

    $lateRow = $service->reportRows(new MetricsFilter(
        ...$period,
        search: 'Sari Telat',
        lateness: LatenessFilter::Late,
    ))->first();

    expect($lateRow)->toMatchArray([
        'id' => $lateCompleted->id,
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Telat',
        'jenis_surat' => 'Surat Uji',
        'petugas' => 'Petugas Satu',
        'status' => RequestStatus::Selesai->value,
        'duration_hours' => 28.0,
        'lateness' => 'late',
    ]);

    $onTimeRow = $service->reportRows(new MetricsFilter(
        ...$period,
        search: $onTime->nomor,
    ))->first();

    expect($onTimeRow['duration_hours'])->toBe(8.0)
        ->and($onTimeRow['lateness'])->toBe('on_time');

    expect($service->reportRows(new MetricsFilter(...$period, search: '%'))->total())->toBe(0);
});

it('summarizes survey scores and lists the newest comments for the filtered requests', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['nama' => 'Surat Uji', 'sla_jam' => 24]);
    $resident = User::factory()->warga()->create();

    $commented = metricsRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-02 16:00:00',
        'user_id' => $resident->id,
    ]);

    $recentComment = metricsRequest($letterType, [
        'nomor' => 'SD-20260305-0001',
        'nama_pemohon' => 'Budi Santoso',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-05 08:00:00',
        'due_at' => '2026-03-06 08:00:00',
        'selesai_at' => '2026-03-05 12:00:00',
        'user_id' => $resident->id,
    ]);

    $silent = metricsRequest($letterType, [
        'nomor' => 'SD-20260307-0001',
        'nama_pemohon' => 'Rina Marlina',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-07 08:00:00',
        'due_at' => '2026-03-08 08:00:00',
        'selesai_at' => '2026-03-07 10:00:00',
        'user_id' => $resident->id,
    ]);

    $outsidePeriod = metricsRequest($letterType, [
        'nomor' => 'SD-20260220-0001',
        'nama_pemohon' => 'Di Luar Periode',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-02-20 08:00:00',
        'due_at' => '2026-02-21 08:00:00',
        'selesai_at' => '2026-02-20 12:00:00',
        'user_id' => $resident->id,
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $commented->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 5,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 4,
        'komentar' => 'Pelayanan cepat dan ramah.',
        'created_at' => '2026-03-18 09:00:00',
        'updated_at' => '2026-03-18 09:00:00',
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $recentComment->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 4,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 4,
        'komentar' => 'Informasi jelas.',
        'created_at' => '2026-03-19 10:00:00',
        'updated_at' => '2026-03-19 10:00:00',
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $silent->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 5,
        'rating_keramahan' => 5,
        'rating_kejelasan' => 5,
        'komentar' => null,
        'created_at' => '2026-03-20 08:00:00',
        'updated_at' => '2026-03-20 08:00:00',
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $outsidePeriod->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 1,
        'rating_keramahan' => 1,
        'rating_kejelasan' => 1,
        'komentar' => 'Di luar periode.',
        'created_at' => '2026-03-20 09:00:00',
        'updated_at' => '2026-03-20 09:00:00',
    ]);

    $service = app(MetricsService::class);
    $filter = new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    );

    $summary = $service->summary($filter);

    expect($summary)->toMatchArray([
        'survey_count' => 3,
        'avg_survey_score' => 4.44,
    ]);

    $comments = $service->latestSurveyComments($filter);

    expect($comments)->toHaveCount(2)
        ->and(array_column($comments, 'komentar'))->toBe(['Informasi jelas.', 'Pelayanan cepat dan ramah.'])
        ->and($comments[0])->toMatchArray([
            'nomor' => 'SD-20260305-0001',
            'nama_pemohon' => 'Budi Santoso',
            'jenis_surat' => 'Surat Uji',
            'skor_rata' => 4.0,
            'created_at' => '2026-03-19T10:00:00+07:00',
        ])
        ->and($comments[1]['skor_rata'])->toBe(4.33);

    $rows = collect($service->reportRows($filter)->items())->keyBy('nomor');

    expect($rows['SD-20260302-0001']['skor_kepuasan'])->toBe(4.33)
        ->and($rows['SD-20260305-0001']['skor_kepuasan'])->toBe(4.0)
        ->and($rows['SD-20260307-0001']['skor_kepuasan'])->toBe(5.0);

    $outsideRows = collect($service->reportRows(new MetricsFilter(
        start: CarbonImmutable::parse('2026-02-01'),
        end: CarbonImmutable::parse('2026-02-28'),
    ))->items())->keyBy('nomor');

    expect($outsideRows['SD-20260220-0001']['skor_kepuasan'])->toBe(1.0);
});

it('ignores surveys when the request filters match no requests', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $letterType = LetterType::factory()->create(['sla_jam' => 24]);
    $resident = User::factory()->warga()->create();
    $request = metricsRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'selesai_at' => '2026-03-02 16:00:00',
        'user_id' => $resident->id,
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $request->id,
        'user_id' => $resident->id,
    ]);

    $service = app(MetricsService::class);
    $filter = new MetricsFilter(
        start: CarbonImmutable::parse('2026-03-01'),
        end: CarbonImmutable::parse('2026-03-31'),
        status: RequestStatus::Ditolak,
    );

    expect($service->summary($filter))->toMatchArray([
        'survey_count' => 0,
        'avg_survey_score' => 0.0,
    ])->and($service->latestSurveyComments($filter))->toBe([]);
});

it('groups trends by day, Monday-based week, and calendar month', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-31 12:00:00'));

    $typeA = LetterType::factory()->create(['kode' => 'A', 'nama' => 'Surat A', 'sla_jam' => 24]);
    $typeB = LetterType::factory()->create(['kode' => 'B', 'nama' => 'Surat B', 'sla_jam' => 48]);

    metricsRequest($typeA, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-02-05 08:00:00',
        'due_at' => '2026-02-06 08:00:00',
    ]);
    metricsRequest($typeA, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-02-10 08:00:00',
        'due_at' => '2026-02-11 08:00:00',
        'selesai_at' => '2026-02-28 15:00:00',
    ]);
    metricsRequest($typeA, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-02-20 08:00:00',
        'due_at' => '2026-02-21 08:00:00',
        'selesai_at' => '2026-03-03 10:00:00',
    ]);
    metricsRequest($typeA, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
    ]);
    metricsRequest($typeB, [
        'status' => RequestStatus::Ditolak,
        'diterima_at' => '2026-03-02 17:00:00',
        'due_at' => '2026-03-04 17:00:00',
    ]);
    metricsRequest($typeB, [
        'status' => RequestStatus::Diterima,
        'diterima_at' => '2026-03-30 09:00:00',
        'due_at' => '2026-04-01 09:00:00',
    ]);

    $service = app(MetricsService::class);
    $filter = new MetricsFilter(
        start: CarbonImmutable::parse('2026-02-01'),
        end: CarbonImmutable::parse('2026-03-31'),
    );
    $trends = $service->trends($filter);

    $daily = collect($trends['daily'])->keyBy('start');
    $weekly = collect($trends['weekly'])->keyBy('start');
    $monthly = $trends['monthly'];

    expect($trends['daily'])->toHaveCount(59)
        ->and($daily['2026-02-05'])->toMatchArray(['received' => 1, 'completed' => 0])
        ->and($daily['2026-02-20'])->toMatchArray(['received' => 1, 'completed' => 0])
        ->and($daily['2026-02-28'])->toMatchArray(['received' => 0, 'completed' => 1])
        ->and($daily['2026-03-02'])->toMatchArray(['received' => 2, 'completed' => 0])
        ->and($daily['2026-03-03'])->toMatchArray(['received' => 0, 'completed' => 1])
        ->and($trends['weekly'])->toHaveCount(10)
        ->and($weekly['2026-02-02'])->toMatchArray([
            'end' => '2026-02-08',
            'received' => 1,
            'completed' => 0,
        ])
        ->and($weekly['2026-02-09'])->toMatchArray(['received' => 1, 'completed' => 0])
        ->and($weekly['2026-02-16'])->toMatchArray(['received' => 1, 'completed' => 0])
        ->and($weekly['2026-02-23'])->toMatchArray(['received' => 0, 'completed' => 1])
        ->and($weekly['2026-03-02'])->toMatchArray(['received' => 2, 'completed' => 1])
        ->and($weekly['2026-03-30'])->toMatchArray([
            'end' => '2026-03-31',
            'received' => 1,
            'completed' => 0,
        ])
        ->and($monthly)->toHaveCount(2)
        ->and($monthly[0])->toMatchArray([
            'start' => '2026-02-01',
            'end' => '2026-02-28',
            'received' => 3,
            'completed' => 1,
        ])
        ->and($monthly[1])->toMatchArray([
            'start' => '2026-03-01',
            'end' => '2026-03-31',
            'received' => 3,
            'completed' => 1,
        ]);

    $onlyTypeA = $service->trends(new MetricsFilter(
        start: CarbonImmutable::parse('2026-02-01'),
        end: CarbonImmutable::parse('2026-03-31'),
        letterTypeId: $typeA->id,
    ));

    expect($onlyTypeA['monthly'][0])->toMatchArray(['received' => 3, 'completed' => 1])
        ->and($onlyTypeA['monthly'][1])->toMatchArray(['received' => 1, 'completed' => 1]);
});
