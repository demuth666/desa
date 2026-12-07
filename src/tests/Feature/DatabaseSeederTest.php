<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\RequestStatusLog;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('seeds the default staff accounts', function (): void {
    $this->seed();

    $users = User::query()
        ->whereIn('role', [UserRole::Admin, UserRole::KepalaDesa, UserRole::PerangkatDesa])
        ->get();

    expect($users)->toHaveCount(4)
        ->and($users->where('role', UserRole::Admin))->toHaveCount(1)
        ->and($users->where('role', UserRole::KepalaDesa))->toHaveCount(1)
        ->and($users->where('role', UserRole::PerangkatDesa))->toHaveCount(2);

    $admin = $users->firstWhere('email', 'admin@simpel-desa.test');

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->nik)->toBeNull()
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue();

    expect($users->firstWhere('email', 'kepala-desa@simpel-desa.test')?->role)
        ->toBe(UserRole::KepalaDesa)
        ->and($users->firstWhere('email', 'perangkat1@simpel-desa.test')?->role)
        ->toBe(UserRole::PerangkatDesa)
        ->and($users->firstWhere('email', 'perangkat2@simpel-desa.test')?->role)
        ->toBe(UserRole::PerangkatDesa);

    expect(User::query()->where('email', 'bidang-umum@simpel-desa.test')->first()?->role)
        ->toBe(UserRole::BidangUmum)
        ->and(User::query()->where('role', UserRole::AdminBidang)->count())
        ->toBe(3);
});

it('seeds demo resident accounts with fictional identities', function (): void {
    $this->seed();

    $residents = User::query()->where('role', UserRole::Warga)->get();

    expect($residents)->toHaveCount(24)
        ->and($residents->pluck('nik')->unique())->toHaveCount(24)
        ->and($residents->pluck('email')->unique())->toHaveCount(24);

    $resident = User::query()->where('email', 'warga01@simpel-desa.test')->sole();

    expect($resident->name)->toBe('Asep Sunandar')
        ->and($resident->nik)->toHaveLength(16)
        ->and($resident->nik)->toStartWith('3204')
        ->and($resident->is_active)->toBeTrue()
        ->and(Hash::check('password', $resident->password))->toBeTrue();
});

it('seeds the twelve letter types with their initial SLA', function (): void {
    $this->seed();

    $expected = [
        'PENGANTAR_KTP_KK' => ['Surat Pengantar KTP/KK', 24],
        'DOMISILI' => ['Surat Keterangan Domisili', 24],
        'USAHA' => ['Surat Keterangan Usaha', 48],
        'SKTM' => ['Surat Keterangan Tidak Mampu', 48],
        'BELUM_MENIKAH' => ['Surat Keterangan Belum Menikah', 24],
        'PENGANTAR_SKCK' => ['Surat Pengantar SKCK', 24],
        'TANAH_BANGUNAN' => ['Surat Keterangan Tanah/Bangunan', 72],
        'AHLI_WARIS' => ['Surat Keterangan Ahli Waris', 72],
        'BEDA_NAMA' => ['Surat Keterangan Beda Nama', 48],
        'PENGHASILAN_SERBAGUNA' => ['Surat Keterangan Penghasilan dan Serbaguna', 48],
        'KEHILANGAN_KEBAKARAN' => ['Surat Keterangan Kehilangan dan Kebakaran', 24],
        'LUAR_KOTA' => ['Surat Keterangan Berada di Luar Kota', 24],
    ];

    $letterTypes = LetterType::query()->get()->keyBy('kode');

    expect($letterTypes)->toHaveCount(12);

    foreach ($expected as $kode => [$nama, $slaJam]) {
        $letterType = $letterTypes->get($kode);

        expect($letterType?->nama)->toBe($nama)
            ->and($letterType?->sla_jam)->toBe($slaJam)
            ->and($letterType?->requiredDocuments())->not->toBeEmpty()
            ->and($letterType?->is_active)->toBeTrue();
    }
});

it('can run the seeder more than once without duplicating data', function (): void {
    $this->seed();

    $counts = [
        'users' => User::query()->count(),
        'letter_types' => LetterType::query()->count(),
        'service_requests' => ServiceRequest::withTrashed()->count(),
        'status_logs' => RequestStatusLog::query()->count(),
        'surveys' => SatisfactionSurvey::query()->count(),
    ];

    $this->seed();

    expect(User::query()->count())->toBe($counts['users'])
        ->and(LetterType::query()->count())->toBe($counts['letter_types'])
        ->and(ServiceRequest::withTrashed()->count())->toBe($counts['service_requests'])
        ->and(RequestStatusLog::query()->count())->toBe($counts['status_logs'])
        ->and(SatisfactionSurvey::query()->count())->toBe($counts['surveys'])
        ->and($counts['service_requests'])->toBe(300)
        ->and($counts['surveys'])->toBeGreaterThan(0);
});

it('does not overwrite admin changes when the seeder is rerun', function (): void {
    $this->seed();

    $letterType = LetterType::query()->where('kode', 'SKTM')->sole();
    $letterType->update(['sla_jam' => 12, 'is_active' => false]);

    $admin = User::query()->where('email', 'admin@simpel-desa.test')->sole();
    $admin->update(['name' => 'Admin Baru', 'password' => 'kata-sandi-baru']);

    $this->seed();

    expect($letterType->refresh()->sla_jam)->toBe(12)
        ->and($letterType->is_active)->toBeFalse()
        ->and($admin->refresh()->name)->toBe('Admin Baru')
        ->and(Hash::check('kata-sandi-baru', $admin->password))->toBeTrue();
});
