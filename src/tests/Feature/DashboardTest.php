<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\MetricsFilter;
use App\Services\MetricsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admins_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->admin()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_the_dashboard_shows_the_same_indicators_as_the_metrics_service(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();
        $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);
        $resident = User::factory()->warga()->create();
        $letterType = LetterType::factory()->create(['nama' => 'Surat Domisili', 'sla_jam' => 24]);
        LetterType::factory()->create(['nama' => 'Surat Usaha', 'sla_jam' => 48]);

        $completedOnTime = $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Selesai,
            'diterima_at' => '2026-03-02 08:00:00',
            'due_at' => '2026-03-03 08:00:00',
            'selesai_at' => '2026-03-02 16:00:00',
            'petugas_id' => $officer->id,
        ]);

        $completedLate = $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Selesai,
            'diterima_at' => '2026-03-05 08:00:00',
            'due_at' => '2026-03-06 08:00:00',
            'selesai_at' => '2026-03-07 08:00:00',
            'petugas_id' => $officer->id,
        ]);

        $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Diproses,
            'diterima_at' => '2026-03-10 08:00:00',
            'due_at' => '2026-03-11 08:00:00',
            'diproses_at' => '2026-03-10 09:00:00',
            'petugas_id' => $officer->id,
        ]);

        $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Diterima,
            'diterima_at' => '2026-03-19 14:00:00',
            'due_at' => '2026-03-20 14:00:00',
        ]);

        $this->createDashboardRequest($letterType, [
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
            'komentar' => 'Pelayanan cepat dan ramah.',
            'created_at' => '2026-03-18 09:00:00',
            'updated_at' => '2026-03-18 09:00:00',
        ]);

        SatisfactionSurvey::factory()->create([
            'permohonan_id' => $completedLate->id,
            'user_id' => $resident->id,
            'rating_kecepatan' => 4,
            'rating_keramahan' => 4,
            'rating_kejelasan' => 3,
            'komentar' => null,
            'created_at' => '2026-03-19 10:00:00',
            'updated_at' => '2026-03-19 10:00:00',
        ]);

        $filter = new MetricsFilter(
            start: CarbonImmutable::parse('2026-03-01'),
            end: CarbonImmutable::parse('2026-03-20'),
        );
        $service = app(MetricsService::class);
        $summary = $service->summary($filter);
        $statuses = $service->statusBreakdown($filter);
        $letterTypes = $service->byLetterType($filter);
        $officers = $service->byOfficer($filter);
        $attention = collect($service->lateRequests($filter, 10))
            ->merge($service->nearLateRequests($filter, 10))
            ->unique('id')
            ->sortBy('due_at')
            ->take(10)
            ->values()
            ->all();
        $trends = $service->trends($filter);
        $surveyComments = $service->latestSurveyComments($filter);

        $this->actingAs($admin)
            ->get('/dashboard?period=custom&start=2026-03-01&end=2026-03-20')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard', false)
                ->where('filters.period', 'custom')
                ->where('filters.start', '2026-03-01')
                ->where('filters.end', '2026-03-20')
                ->where('summary', fn (Collection $value): bool => $value->all() == $summary)
                ->where('statuses', fn (Collection $value): bool => $value->all() == $statuses)
                ->where('letterTypes', fn (Collection $value): bool => $value->all() == $letterTypes)
                ->where('officers', fn (Collection $value): bool => $value->all() == $officers)
                ->where('attention', fn (Collection $value): bool => $value->all() == $attention)
                ->where('trends', fn (Collection $value): bool => $value->all() == $trends)
                ->where('surveyComments', fn (Collection $value): bool => $value->all() == $surveyComments)
            );

        $this->assertSame(5, $summary['total']);
        $this->assertSame(2, $summary['late']);
        $this->assertSame(1, $summary['near_late']);
        $this->assertSame(28.0, $summary['avg_duration_hours']);
        $this->assertSame(2, $summary['survey_count']);
        $this->assertSame(4.0, $summary['avg_survey_score']);
        $this->assertCount(3, $attention);
        $this->assertCount(1, $surveyComments);
        $this->assertContains(RequestStatus::Selesai->value, array_column($attention, 'status'));
    }

    public function test_each_period_limits_the_requests_counted(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();
        $letterType = LetterType::factory()->create(['sla_jam' => 24]);

        foreach (['2026-02-28', '2026-03-10', '2026-03-17', '2026-03-20'] as $date) {
            $this->createDashboardRequest($letterType, [
                'diterima_at' => $date.' 08:00:00',
                'due_at' => $date.' 20:00:00',
            ]);
        }

        $expected = [
            'today' => ['total' => 1, 'start' => '2026-03-20', 'end' => '2026-03-20'],
            'week' => ['total' => 2, 'start' => '2026-03-14', 'end' => '2026-03-20'],
            'month' => ['total' => 3, 'start' => '2026-03-01', 'end' => '2026-03-20'],
        ];

        foreach ($expected as $period => $values) {
            $this->actingAs($admin)
                ->get('/dashboard?period='.$period)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('filters.period', $period)
                    ->where('filters.start', $values['start'])
                    ->where('filters.end', $values['end'])
                    ->where('summary.total', $values['total'])
                );
        }

        $this->actingAs($admin)
            ->get('/dashboard?period=custom&start=2026-03-17&end=2026-03-20')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', 'custom')
                ->where('summary.total', 2)
            );

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.period', 'month')
                ->where('summary.total', 3)
            );
    }

    public function test_the_custom_range_is_validated(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/dashboard')
            ->get('/dashboard?period=custom&start=2026-03-20&end=2026-03-01')
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('end');

        $this->actingAs($admin)
            ->from('/dashboard')
            ->get('/dashboard?period=custom&start=2026-03-01')
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('end');

        $this->actingAs($admin)
            ->from('/dashboard')
            ->get('/dashboard?period=year')
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('period');
    }

    public function test_the_custom_range_cannot_end_after_today(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/dashboard')
            ->get('/dashboard?period=custom&start=2026-03-01&end=2026-03-21')
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('end');
    }

    public function test_the_date_limits_follow_the_oldest_request_and_today(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();
        $letterType = LetterType::factory()->create();

        $this->createDashboardRequest($letterType, [
            'diterima_at' => '2026-02-05 09:00:00',
            'due_at' => '2026-02-06 09:00:00',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dateLimits.start', '2026-02-05')
                ->where('dateLimits.end', '2026-03-20')
            );
    }

    public function test_the_date_limits_default_to_today_when_there_are_no_requests(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dateLimits.start', '2026-03-20')
                ->where('dateLimits.end', '2026-03-20')
                ->where('summary.total', 0)
            );
    }

    public function test_the_dashboard_satisfaction_score_matches_the_survey_rows(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

        $admin = User::factory()->admin()->create();
        $resident = User::factory()->warga()->create();
        $letterType = LetterType::factory()->create(['sla_jam' => 24]);

        $requestOne = $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Selesai,
            'diterima_at' => '2026-03-02 08:00:00',
            'due_at' => '2026-03-03 08:00:00',
            'selesai_at' => '2026-03-02 16:00:00',
        ]);
        $requestTwo = $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Selesai,
            'diterima_at' => '2026-03-05 08:00:00',
            'due_at' => '2026-03-06 08:00:00',
            'selesai_at' => '2026-03-05 12:00:00',
        ]);
        $outsideRequest = $this->createDashboardRequest($letterType, [
            'status' => RequestStatus::Selesai,
            'diterima_at' => '2026-02-15 08:00:00',
            'due_at' => '2026-02-16 08:00:00',
            'selesai_at' => '2026-02-15 12:00:00',
        ]);

        SatisfactionSurvey::factory()->create([
            'permohonan_id' => $requestOne->id,
            'user_id' => $resident->id,
            'rating_kecepatan' => 5,
            'rating_keramahan' => 4,
            'rating_kejelasan' => 4,
            'komentar' => 'Pelayanan cepat dan ramah.',
            'created_at' => '2026-03-18 09:00:00',
            'updated_at' => '2026-03-18 09:00:00',
        ]);
        SatisfactionSurvey::factory()->create([
            'permohonan_id' => $requestTwo->id,
            'user_id' => $resident->id,
            'rating_kecepatan' => 2,
            'rating_keramahan' => 3,
            'rating_kejelasan' => 2,
            'komentar' => null,
            'created_at' => '2026-03-19 10:00:00',
            'updated_at' => '2026-03-19 10:00:00',
        ]);
        SatisfactionSurvey::factory()->create([
            'permohonan_id' => $outsideRequest->id,
            'user_id' => $resident->id,
            'rating_kecepatan' => 1,
            'rating_keramahan' => 1,
            'rating_kejelasan' => 1,
            'komentar' => 'Survei di luar periode.',
            'created_at' => '2026-03-19 11:00:00',
            'updated_at' => '2026-03-19 11:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/dashboard?period=custom&start=2026-03-01&end=2026-03-20')
            ->assertOk();

        $props = $response->viewData('page')['props'];
        $expectedAverage = round((float) SatisfactionSurvey::query()
            ->whereIn('permohonan_id', [$requestOne->id, $requestTwo->id])
            ->avg('skor_rata'), 2);

        $this->assertSame($expectedAverage, $props['summary']['avg_survey_score']);
        $this->assertSame(2, $props['summary']['survey_count']);
        $this->assertCount(1, $props['surveyComments']);
        $this->assertSame('Pelayanan cepat dan ramah.', $props['surveyComments'][0]['komentar']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDashboardRequest(LetterType $letterType, array $attributes): ServiceRequest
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
}
