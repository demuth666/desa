<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use App\Models\RequestStatusLog;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Village;
use Illuminate\Support\Facades\Hash;

it('seeds default villages and only the admin account', function (): void {
    $this->seed();

    $villages = Village::query()->get()->keyBy('kode');

    expect($villages)->toHaveCount(3)
        ->and($villages->has('SUKAMAJU'))->toBeTrue()
        ->and($villages->has('MEKARSARI'))->toBeTrue()
        ->and($villages->has('CIBIRU'))->toBeTrue();

    $admin = User::query()->where('email', 'admin@simpel-desa.test')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->desa_id)->toBeNull()
        ->and($admin->nik)->toBeNull()
        ->and($admin->is_active)->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue();

    expect(User::query()->count())->toBe(1)
        ->and(User::query()->where('role', UserRole::Admin)->count())->toBe(1)
        ->and(User::query()->where('role', '!=', UserRole::Admin)->count())->toBe(0)
        ->and(ServiceRequest::withTrashed()->count())->toBe(0);
});

it('seeds the thirteen letter types mapped to Kasi divisions', function (): void {
    $this->seed();

    $expected = [
        // Kasi Pemerintahan
        'DOMISILI' => ['Surat Keterangan Domisili', 24, VillageDivision::Pemerintahan],
        'TANAH_BANGUNAN' => ['Surat Keterangan Tanah/Bangunan', 72, VillageDivision::Pemerintahan],
        'PENGANTAR_KTP_KK' => ['Surat Pengantar KTP dan KK', 24, VillageDivision::Pemerintahan],
        // Kasi Pelayanan
        'BEDA_NAMA' => ['Surat Keterangan Beda Nama', 48, VillageDivision::Pelayanan],
        'BELUM_MENIKAH' => ['Surat Keterangan Belum Menikah', 24, VillageDivision::Pelayanan],
        'LUAR_KOTA' => ['Surat Keterangan Berada di Luar Kota', 24, VillageDivision::Pelayanan],
        'KEHILANGAN' => ['Surat Keterangan Kehilangan', 24, VillageDivision::Pelayanan],
        'PENGHASILAN' => ['Surat Keterangan Penghasilan', 48, VillageDivision::Pelayanan],
        'SERBAGUNA' => ['Surat Keterangan Serbaguna', 48, VillageDivision::Pelayanan],
        'PENGANTAR_SKCK' => ['Surat Pengantar SKCK', 24, VillageDivision::Pelayanan],
        // Kasi Kesejahteraan
        'KEBAKARAN' => ['Surat Keterangan Kebakaran', 24, VillageDivision::Kesejahteraan],
        'SKTM' => ['Surat Keterangan Tidak Mampu', 48, VillageDivision::Kesejahteraan],
        'USAHA' => ['Surat Keterangan Usaha', 48, VillageDivision::Kesejahteraan],
    ];

    $letterTypes = LetterType::query()->get()->keyBy('kode');

    expect($letterTypes)->toHaveCount(13);

    foreach ($expected as $kode => [$nama, $slaJam, $bidang]) {
        $letterType = $letterTypes->get($kode);

        expect($letterType?->nama)->toBe($nama)
            ->and($letterType?->sla_jam)->toBe($slaJam)
            ->and($letterType?->bidang)->toBe($bidang)
            ->and($letterType?->requiredDocuments())->not->toBeEmpty()
            ->and($letterType?->is_active)->toBeTrue();
    }
});

it('can run the seeder more than once without duplicating data', function (): void {
    $this->seed();

    $counts = [
        'villages' => Village::query()->count(),
        'users' => User::query()->count(),
        'letter_types' => LetterType::query()->count(),
        'service_requests' => ServiceRequest::withTrashed()->count(),
        'status_logs' => RequestStatusLog::query()->count(),
        'surveys' => SatisfactionSurvey::query()->count(),
    ];

    $this->seed();

    expect(Village::query()->count())->toBe($counts['villages'])
        ->and(User::query()->count())->toBe($counts['users'])
        ->and(LetterType::query()->count())->toBe($counts['letter_types'])
        ->and(ServiceRequest::withTrashed()->count())->toBe($counts['service_requests'])
        ->and(RequestStatusLog::query()->count())->toBe($counts['status_logs'])
        ->and(SatisfactionSurvey::query()->count())->toBe($counts['surveys'])
        ->and($counts['users'])->toBe(1)
        ->and($counts['service_requests'])->toBe(0);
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
