<?php

declare(strict_types=1);

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoDataSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('seeds three hundred varied requests spread over three months', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00:00'));
    $this->seed();
    $this->seed(DemoDataSeeder::class);

    $now = CarbonImmutable::now();
    $requests = ServiceRequest::query()->with('letterType')->get();

    expect($requests)->toHaveCount(300)
        ->and($requests->pluck('nomor')->unique())->toHaveCount(300);

    $statusCounts = $requests->countBy(fn (ServiceRequest $request): string => $request->status->value);

    foreach (RequestStatus::cases() as $status) {
        expect($statusCounts->get($status->value, 0))->toBeGreaterThan(0);
    }

    expect($requests->pluck('jenis_surat_id')->unique())->toHaveCount(13)
        ->and($requests->pluck('desa_id')->filter()->unique())->toHaveCount(3)
        ->and($requests->pluck('petugas_id')->filter()->unique())->toHaveCount(1)
        ->and($requests->pluck('sumber')->unique()->values()->all())->toEqualCanonicalizing([
            RequestSource::Warga,
            RequestSource::Manual,
            RequestSource::Import,
        ]);

    foreach ($requests as $request) {
        expect($request->nomor)->toMatch('/^SD-\d{8}-\d{4}$/')
            ->and($request->nik_pemohon)->toHaveLength(16)
            ->and($request->nik_pemohon)->toStartWith('3204')
            ->and($request->diterima_at->greaterThanOrEqualTo($now->subDays(90)))->toBeTrue()
            ->and($request->diterima_at->lessThanOrEqualTo($now))->toBeTrue()
            ->and($request->due_at->equalTo($request->diterima_at->addHours($request->letterType->sla_jam)))->toBeTrue();

        if ($request->diproses_at !== null) {
            expect($request->diproses_at->lessThanOrEqualTo($now))->toBeTrue()
                ->and($request->diproses_at->greaterThanOrEqualTo($request->diterima_at))->toBeTrue();
        }

        if ($request->selesai_at !== null) {
            expect($request->selesai_at->lessThanOrEqualTo($now))->toBeTrue()
                ->and($request->selesai_at->greaterThan($request->diterima_at))->toBeTrue();
        }
    }

    $completedLate = $requests
        ->filter(fn (ServiceRequest $request): bool => $request->status === RequestStatus::Selesai
            && $request->selesai_at->greaterThan($request->due_at))
        ->count();

    $openLate = $requests
        ->filter(fn (ServiceRequest $request): bool => in_array($request->status, [RequestStatus::Diterima, RequestStatus::Diproses], true)
            && $request->due_at->lessThan($now))
        ->count();

    $nearLate = $requests
        ->filter(fn (ServiceRequest $request): bool => in_array($request->status, [RequestStatus::Diterima, RequestStatus::Diproses], true)
            && $request->due_at->greaterThan($now)
            && $request->due_at->diffInMinutes($now, true) < $request->letterType->sla_jam * 60 * 0.25)
        ->count();

    expect($completedLate)->toBeGreaterThan(0)
        ->and($openLate)->toBeGreaterThan(0)
        ->and($nearLate)->toBeGreaterThanOrEqual(4)
        ->and(SatisfactionSurvey::query()->count())->toBeGreaterThan(0);
});

it('keeps demo timelines and surveys internally consistent', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00:00'));
    $this->seed();
    $this->seed(DemoDataSeeder::class);

    $requests = ServiceRequest::query()
        ->with([
            'statusLogs' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
            'satisfactionSurvey',
        ])
        ->get();

    foreach ($requests as $request) {
        $logs = $request->statusLogs;

        expect($logs)->not->toBeEmpty();

        $first = $logs->first();
        $last = $logs->last();

        expect($first->status_dari)->toBeNull()
            ->and($first->status_ke)->toBe(RequestStatus::Diterima)
            ->and($first->created_at->equalTo($request->diterima_at))->toBeTrue()
            ->and($last->status_ke)->toBe($request->status);

        if ($request->sumber === RequestSource::Warga) {
            expect($first->diubah_oleh)->toBe($request->user_id);
        }

        $previousAt = null;

        foreach ($logs as $log) {
            if ($previousAt !== null) {
                expect($log->created_at->greaterThanOrEqualTo($previousAt))->toBeTrue();
            }

            $previousAt = $log->created_at;
        }

        if ($request->status === RequestStatus::Ditolak) {
            expect($request->catatan)->not->toBeNull()
                ->and($last->catatan)->toBe($request->catatan);
        }

        if ($request->status === RequestStatus::Selesai) {
            expect($request->diproses_at)->not->toBeNull()
                ->and($request->selesai_at)->not->toBeNull()
                ->and($last->created_at->equalTo($request->selesai_at))->toBeTrue();
        }

        if ($request->status === RequestStatus::Diproses) {
            expect($request->diproses_at)->not->toBeNull()
                ->and($last->created_at->equalTo($request->diproses_at))->toBeTrue();
        }
    }

    $surveys = SatisfactionSurvey::query()->with('serviceRequest')->get();

    expect($surveys)->not->toBeEmpty()
        ->and($surveys->pluck('permohonan_id')->unique())->toHaveCount($surveys->count());

    foreach ($surveys as $survey) {
        $request = $survey->serviceRequest;
        $average = ($survey->rating_kecepatan + $survey->rating_keramahan + $survey->rating_kejelasan) / 3;

        expect($request->status)->toBe(RequestStatus::Selesai)
            ->and($survey->user_id)->toBe($request->user_id)
            ->and($survey->created_at->greaterThanOrEqualTo($request->selesai_at))->toBeTrue()
            ->and((float) $survey->skor_rata)->toBe(round($average, 2));
    }

    $residents = User::query()->where('role', UserRole::Warga)->get();
    $residentIds = ServiceRequest::query()
        ->whereNotNull('user_id')
        ->distinct()
        ->pluck('user_id');

    expect($residents)->toHaveCount(24)
        ->and($residentIds)->toHaveCount(24)
        ->and(array_diff($residents->modelKeys(), $residentIds->all()))->toBe([]);
});

it('renders a lively dashboard from the demo dataset', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00:00'));
    $this->seed();
    $this->seed(DemoDataSeeder::class);

    $admin = User::query()->where('email', 'admin@simpel-desa.test')->sole();
    $today = CarbonImmutable::now();

    $this->actingAs($admin)
        ->get('/dashboard?'.http_build_query([
            'period' => 'custom',
            'start' => $today->subDays(89)->toDateString(),
            'end' => $today->toDateString(),
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard', false)
            ->where('summary.total', 300)
            ->where('summary.completed', fn (int $value): bool => $value > 0)
            ->where('summary.late', fn (int $value): bool => $value > 0)
            ->where('summary.survey_count', fn (int $value): bool => $value > 0)
            ->has('statuses', 6)
            ->has('letterTypes', 13)
            ->has('officers', 1)
            ->has('attention', 10)
            ->where('trends.daily', fn ($value): bool => count($value) === 90)
            ->has('surveyComments', 5));
});
