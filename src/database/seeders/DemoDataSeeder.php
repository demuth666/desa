<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\LetterType;
use App\Models\RequestStatusLog;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Village;
use App\Support\ServiceRequestRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Builds a demo dataset that makes the dashboard look alive.
 *
 * Every resident, name, NIK, phone number, and comment here is fictional.
 * The dataset is generated from a fixed random seed, so a fresh seed always
 * produces the same spread. Requests already present are never duplicated.
 */
class DemoDataSeeder extends Seeder
{
    private const REQUEST_COUNT = 300;

    private const PERIOD_DAYS = 90;

    private const RANDOM_SEED = 20261125;

    /**
     * @var list<array{nama: string, alamat: string}>
     */
    private const RESIDENTS = [
        ['nama' => 'Asep Sunandar', 'alamat' => 'Dusun Cibiru, RT 01/RW 02'],
        ['nama' => 'Neneng Kurniasih', 'alamat' => 'Dusun Cidahu, RT 03/RW 01'],
        ['nama' => 'Dedi Supriatna', 'alamat' => 'Dusun Cimuncang, RT 02/RW 03'],
        ['nama' => 'Euis Komariah', 'alamat' => 'Dusun Cipari, RT 04/RW 02'],
        ['nama' => 'Dadang Hermawan', 'alamat' => 'Dusun Cikadu, RT 01/RW 04'],
        ['nama' => 'Lilis Suryani', 'alamat' => 'Dusun Cileungsing, RT 02/RW 01'],
        ['nama' => 'Agus Setiawan', 'alamat' => 'Dusun Cibiru, RT 03/RW 04'],
        ['nama' => 'Rina Marlina', 'alamat' => 'Dusun Cidahu, RT 01/RW 03'],
        ['nama' => 'Yayat Hidayat', 'alamat' => 'Dusun Cimuncang, RT 04/RW 01'],
        ['nama' => 'Tati Nurhayati', 'alamat' => 'Dusun Cipari, RT 02/RW 04'],
        ['nama' => 'Ade Irfan', 'alamat' => 'Dusun Cikadu, RT 03/RW 02'],
        ['nama' => 'Wulan Sari', 'alamat' => 'Dusun Cileungsing, RT 01/RW 01'],
        ['nama' => 'Iwan Gunawan', 'alamat' => 'Dusun Cibiru, RT 04/RW 03'],
        ['nama' => 'Sri Wahyuni', 'alamat' => 'Dusun Cidahu, RT 02/RW 02'],
        ['nama' => 'Rudi Hartono', 'alamat' => 'Dusun Cimuncang, RT 01/RW 01'],
        ['nama' => 'Dewi Lestari', 'alamat' => 'Dusun Cipari, RT 03/RW 03'],
        ['nama' => 'Bambang Sutrisno', 'alamat' => 'Dusun Cikadu, RT 02/RW 01'],
        ['nama' => 'Nia Kurniawati', 'alamat' => 'Dusun Cileungsing, RT 04/RW 04'],
        ['nama' => 'Hendra Gunadi', 'alamat' => 'Dusun Cibiru, RT 02/RW 04'],
        ['nama' => 'Sinta Amelia', 'alamat' => 'Dusun Cidahu, RT 04/RW 02'],
        ['nama' => 'Dede Saepuloh', 'alamat' => 'Dusun Cimuncang, RT 03/RW 04'],
        ['nama' => 'Fitri Handayani', 'alamat' => 'Dusun Cipari, RT 01/RW 01'],
        ['nama' => 'Arif Rahman', 'alamat' => 'Dusun Cikadu, RT 04/RW 03'],
        ['nama' => 'Maya Puspita', 'alamat' => 'Dusun Cileungsing, RT 03/RW 02'],
    ];

    /**
     * Common letters are requested more often, but every type is used.
     *
     * @var array<string, int>
     */
    private const LETTER_TYPE_WEIGHTS = [
        'PENGANTAR_KTP_KK' => 14,
        'DOMISILI' => 13,
        'SKTM' => 12,
        'USAHA' => 10,
        'PENGANTAR_SKCK' => 8,
        'BELUM_MENIKAH' => 7,
        'PENGHASILAN' => 6,
        'SERBAGUNA' => 6,
        'KEHILANGAN' => 5,
        'KEBAKARAN' => 4,
        'LUAR_KOTA' => 5,
        'BEDA_NAMA' => 5,
        'TANAH_BANGUNAN' => 5,
    ];

    /**
     * @var array<string, list<string>>
     */
    private const PURPOSES = [
        'PENGANTAR_KTP_KK' => ['Pengurusan KTP baru', 'Perpanjangan KTP', 'Pembuatan Kartu Keluarga'],
        'DOMISILI' => ['Keperluan pendaftaran sekolah', 'Persyaratan melamar pekerjaan', 'Administrasi bank'],
        'USAHA' => ['Persyaratan pengajuan pinjaman usaha', 'Pendaftaran usaha warung', 'Keperluan kemitraan dagang'],
        'SKTM' => ['Pengajuan bantuan pendidikan', 'Persyaratan beasiswa', 'Bantuan sosial keluarga'],
        'BELUM_MENIKAH' => ['Persyaratan melamar pekerjaan', 'Administrasi pendaftaran kerja'],
        'PENGANTAR_SKCK' => ['Persyaratan melamar pekerjaan', 'Pendaftaran seleksi instansi'],
        'TANAH_BANGUNAN' => ['Keperluan jual beli tanah', 'Pengurusan izin bangunan'],
        'BEDA_NAMA' => ['Perbaikan data dokumen', 'Persyaratan administrasi sekolah'],
        'PENGHASILAN' => ['Persyaratan beasiswa', 'Administrasi pengajuan kredit'],
        'SERBAGUNA' => ['Keperluan administrasi umum', 'Persyaratan pendaftaran sekolah'],
        'KEHILANGAN' => ['Laporan kehilangan dokumen', 'Pengurusan penggantian kartu identitas'],
        'KEBAKARAN' => ['Persyaratan klaim asuransi', 'Pengajuan bantuan musibah kebakaran'],
        'LUAR_KOTA' => ['Keperluan perjalanan dinas', 'Persyaratan menginap di luar kota'],
    ];

    /**
     * @var list<string>
     */
    private const REJECTION_NOTES = [
        'Persyaratan belum lengkap.',
        'Berkas tidak sesuai dengan data kependudukan.',
        'Pemohon tidak memenuhi syarat administrasi.',
        'Dokumen pendukung belum diserahkan.',
    ];

    /**
     * @var list<string>
     */
    private const CANCELLATION_NOTES = [
        'Dibatalkan oleh pemohon.',
        'Pemohon tidak melanjutkan proses.',
        'Permohonan dibatalkan karena kebutuhan sudah terpenuhi.',
    ];

    /**
     * @var list<string>
     */
    private const SURVEY_COMMENTS = [
        'Pelayanan cepat dan petugasnya ramah.',
        'Prosesnya mudah, terima kasih.',
        'Surat selesai sesuai perkiraan.',
        'Petugas informatif dan membantu.',
        'Ruang tunggu nyaman, pelayanan baik.',
        'Agak lama menunggu, tapi hasilnya memuaskan.',
        'Informasi alur pengajuan perlu diperjelas.',
        'Pelayanan sudah baik, mungkin bisa lebih cepat.',
        'Petugas ramah, namun antrean cukup panjang.',
        'Terima kasih, pelayanan memuaskan.',
        'Sosialisasi persyaratan bisa ditingkatkan.',
        'Cukup membantu untuk kebutuhan administrasi.',
    ];

    /**
     * @var list<string>
     */
    private const LATE_SURVEY_COMMENTS = [
        'Pelayanan cukup lama, tetapi petugas membantu.',
        'Surat melewati perkiraan waktu selesai.',
        'Informasi perkembangan permohonan belum jelas.',
        'Petugas ramah, hanya saja prosesnya lambat.',
        'Perlu peningkatan ketepatan waktu pelayanan.',
    ];

    private Randomizer $random;

    public function __construct()
    {
        $this->random = new Randomizer(new Mt19937(self::RANDOM_SEED));
    }

    public function run(): void
    {
        // A second run must not append another three months of demo requests.
        if (ServiceRequest::query()->withTrashed()->exists()) {
            return;
        }

        $this->seedRequests($this->seedResidents());
    }

    /**
     * @return Collection<int, User>
     */
    private function seedResidents(): Collection
    {
        $residents = new Collection;
        $villages = Village::query()->orderBy('id')->get();
        // Hash once; the hashed cast leaves an already hashed value untouched.
        $password = Hash::make('password');

        foreach (self::RESIDENTS as $index => $resident) {
            /** @var Village|null $village */
            $village = $villages->isNotEmpty()
                ? $villages->get($index % $villages->count())
                : null;
            $villageName = $village?->nama ?? 'Desa Sukamaju';

            $residents->push(User::query()->firstOrCreate(
                ['email' => sprintf('warga%02d@simpel-desa.test', $index + 1)],
                [
                    'name' => $resident['nama'],
                    'password' => $password,
                    'role' => UserRole::Warga,
                    'desa_id' => $village?->getKey(),
                    'nik' => $this->residentNik($index),
                    'no_hp' => $this->residentPhone($index),
                    'alamat' => $resident['alamat'].', '.$villageName.', Kabupaten Sumedang',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            ));
        }

        return $residents;
    }

    /**
     * @param  Collection<int, User>  $residents
     */
    private function seedRequests(Collection $residents): void
    {
        $now = CarbonImmutable::now();

        /** @var \Illuminate\Support\Collection<string, LetterType> $letterTypes */
        $letterTypes = LetterType::query()->where('is_active', true)->get()->keyBy('kode');

        if ($letterTypes->isEmpty()) {
            return;
        }

        $weights = array_intersect_key(self::LETTER_TYPE_WEIGHTS, $letterTypes->all());

        $villages = Village::query()->orderBy('id')->get();
        $officers = User::query()
            ->where('role', UserRole::PerangkatDesa)
            ->orderBy('id')
            ->get();
        $officersByVillage = $officers->groupBy('desa_id');

        $admin = User::query()->where('role', UserRole::Admin)->orderBy('id')->firstOrFail();
        $walkIns = $this->walkInIdentities();
        $usedDuplicateKeys = [];
        $numberSequences = [];
        $statusLogs = [];
        $surveys = [];

        DB::transaction(function () use (
            $now,
            $residents,
            $villages,
            $letterTypes,
            $weights,
            $officers,
            $officersByVillage,
            $admin,
            $walkIns,
            &$usedDuplicateKeys,
            &$numberSequences,
            &$statusLogs,
            &$surveys,
        ): void {
            for ($index = 0; $index < self::REQUEST_COUNT; $index++) {
                /** @var LetterType $letterType */
                $letterType = $letterTypes->get($this->weightedKey($weights));

                if ($index < $residents->count()) {
                    // Guarantee every demo resident owns at least one request.
                    $source = RequestSource::Warga;
                    $identity = $this->residentIdentity($residents->get($index));
                } else {
                    [$source, $identity] = $this->pickIdentity($residents, $walkIns);
                }

                $desaId = $identity['user']?->desa_id
                    ?? ($villages->isNotEmpty() ? $villages->get($index % $villages->count())?->getKey() : null);

                $villageOfficers = $desaId !== null && $officersByVillage->has($desaId)
                    ? $officersByVillage->get($desaId)
                    : $officers;

                $slaMinutes = $letterType->sla_jam * 60;

                // Keep a few active requests two hours from their deadline so
                // the near-late table is never empty, whatever time of day the
                // demo is seeded.
                $nearLate = $index >= self::REQUEST_COUNT - 4;

                $receivedAt = $nearLate
                    ? $now->subMinutes(max(60, $slaMinutes - 120))
                    : $this->receivedAt($now);

                // The database rejects a second row with the same NIK, letter
                // type, and received second, so nudge clashes by one minute.
                $duplicateKey = $this->duplicateKey($identity['nik'], $letterType, $receivedAt);

                while (isset($usedDuplicateKeys[$duplicateKey])) {
                    $receivedAt = $receivedAt->addMinute();
                    $duplicateKey = $this->duplicateKey($identity['nik'], $letterType, $receivedAt);
                }

                $usedDuplicateKeys[$duplicateKey] = true;

                $status = match (true) {
                    $nearLate => RequestStatus::Diproses,
                    $index === self::REQUEST_COUNT - 5 => RequestStatus::PerluRevisi,
                    default => $this->feasibleStatus($this->pickStatus($receivedAt, $now), $receivedAt, $now),
                };
                $outcome = $this->buildOutcome($status, $receivedAt, $now, $slaMinutes);

                $status = $outcome['status'];
                $officer = match ($status) {
                    RequestStatus::Diproses, RequestStatus::Selesai => $this->pick($villageOfficers->all()),
                    // Rejection can happen before an officer takes the request,
                    // so only rejected rows with a processing time get one.
                    RequestStatus::Ditolak => $outcome['diproses_at'] === null ? null : $this->pick($villageOfficers->all()),
                    RequestStatus::Diterima, RequestStatus::PerluRevisi, RequestStatus::Dibatalkan => null,
                };

                $verifikasiStatus = match ($status) {
                    RequestStatus::Diproses, RequestStatus::Selesai => VerificationStatus::Disetujui,
                    RequestStatus::PerluRevisi => VerificationStatus::PerluRevisi,
                    default => VerificationStatus::Menunggu,
                };

                // Historical rows are written directly in one transaction so a
                // fresh seed stays fast. Numbers, deadlines, and survey scores
                // still come from the shared helpers used by the real actions.
                $serviceRequest = ServiceRequest::query()->create([
                    'nomor' => $this->nextNumber($receivedAt, $numberSequences),
                    'user_id' => $identity['user']?->getKey(),
                    'desa_id' => $desaId,
                    'nama_pemohon' => $identity['nama'],
                    'nik_pemohon' => $identity['nik'],
                    'no_hp_pemohon' => $identity['no_hp'],
                    'alamat_pemohon' => $identity['user']?->alamat,
                    'jenis_surat_id' => $letterType->getKey(),
                    'bidang' => $letterType->bidang,
                    'keterangan' => $this->purposeFor($letterType->kode),
                    'status' => $status,
                    'sumber' => $source,
                    'petugas_id' => $officer?->getKey(),
                    'diterima_at' => $receivedAt,
                    'diproses_at' => $outcome['diproses_at'],
                    'selesai_at' => $outcome['selesai_at'],
                    'due_at' => ServiceRequestRules::dueAt($receivedAt, $letterType),
                    'catatan' => $outcome['catatan'],
                    'verifikasi_umum_status' => $verifikasiStatus,
                    'verifikasi_umum_catatan' => $status === RequestStatus::PerluRevisi ? $outcome['catatan'] : null,
                ]);

                $initialActor = $source === RequestSource::Warga && $identity['user'] !== null
                    ? $identity['user']
                    : $admin;

                $statusLogs[] = $this->statusLogRow(
                    $serviceRequest,
                    null,
                    RequestStatus::Diterima,
                    $initialActor,
                    null,
                    $receivedAt,
                );

                if ($outcome['diproses_at'] !== null) {
                    $statusLogs[] = $this->statusLogRow(
                        $serviceRequest,
                        RequestStatus::Diterima,
                        RequestStatus::Diproses,
                        $officer ?? $admin,
                        null,
                        $outcome['diproses_at'],
                    );
                }

                if ($outcome['selesai_at'] !== null) {
                    $statusLogs[] = $this->statusLogRow(
                        $serviceRequest,
                        RequestStatus::Diproses,
                        RequestStatus::Selesai,
                        $officer ?? $admin,
                        null,
                        $outcome['selesai_at'],
                    );
                }

                if ($status === RequestStatus::Ditolak && $outcome['final_at'] !== null) {
                    $statusLogs[] = $this->statusLogRow(
                        $serviceRequest,
                        $outcome['diproses_at'] === null ? RequestStatus::Diterima : RequestStatus::Diproses,
                        RequestStatus::Ditolak,
                        $officer ?? $admin,
                        $outcome['catatan'],
                        $outcome['final_at'],
                    );
                }

                if ($status === RequestStatus::Dibatalkan && $outcome['final_at'] !== null) {
                    $statusLogs[] = $this->statusLogRow(
                        $serviceRequest,
                        RequestStatus::Diterima,
                        RequestStatus::Dibatalkan,
                        $identity['user'] ?? $admin,
                        $outcome['catatan'],
                        $outcome['final_at'],
                    );
                }

                if ($status === RequestStatus::PerluRevisi) {
                    $revisedAt = $receivedAt->addMinutes(15);
                    if ($revisedAt->greaterThan($now)) {
                        $revisedAt = $now;
                    }

                    $statusLogs[] = $this->statusLogRow(
                        $serviceRequest,
                        RequestStatus::Diterima,
                        RequestStatus::PerluRevisi,
                        $admin,
                        $outcome['catatan'],
                        $revisedAt,
                    );
                }

                if ($status === RequestStatus::Selesai
                    && $outcome['selesai_at'] !== null
                    && $identity['user'] !== null
                    && $this->random->getInt(1, 100) <= 62) {
                    $surveys[] = $this->surveyRow(
                        $serviceRequest,
                        $identity['user'],
                        $outcome['selesai_at'],
                        $now,
                        $outcome['late'],
                    );
                }
            }

            foreach (array_chunk($statusLogs, 200) as $chunk) {
                RequestStatusLog::query()->insert($chunk);
            }

            foreach (array_chunk($surveys, 200) as $chunk) {
                SatisfactionSurvey::query()->insert($chunk);
            }
        });
    }

    /**
     * @param  Collection<int, User>  $residents
     * @param  list<array{nama: string, nik: string, no_hp: string, user: ?User}>  $walkIns
     * @return array{0: RequestSource, 1: array{nama: string, nik: string, no_hp: string, user: ?User}}
     */
    private function pickIdentity(Collection $residents, array $walkIns): array
    {
        $roll = $this->random->getInt(1, 100);

        if ($roll <= 55) {
            return [RequestSource::Warga, $this->residentIdentity($this->pick($residents->all()))];
        }

        $source = $roll <= 85 ? RequestSource::Manual : RequestSource::Import;

        if ($this->random->getInt(1, 100) <= 45) {
            return [$source, $this->residentIdentity($this->pick($residents->all()))];
        }

        return [$source, $this->pick($walkIns)];
    }

    /**
     * @return array{nama: string, nik: string, no_hp: string, user: User}
     */
    private function residentIdentity(User $resident): array
    {
        return [
            'nama' => $resident->name,
            'nik' => (string) $resident->nik,
            'no_hp' => (string) $resident->no_hp,
            'user' => $resident,
        ];
    }

    /**
     * Walk-in residents have no account, matching manual input and imports.
     *
     * @return list<array{nama: string, nik: string, no_hp: string, user: null}>
     */
    private function walkInIdentities(): array
    {
        $givenNames = [
            'Asep', 'Dedi', 'Euis', 'Neng', 'Yayat', 'Tati',
            'Iwan', 'Lilis', 'Ade', 'Rina', 'Hendra', 'Wulan',
        ];
        $familyNames = [
            'Permana', 'Sutisna', 'Kurnia', 'Nurjaman',
            'Hidayat', 'Suryana', 'Gunawan', 'Rukmana',
        ];

        $identities = [];

        for ($index = 0; $index < 48; $index++) {
            $identities[] = [
                'nama' => $givenNames[$index % count($givenNames)]
                    .' '.$familyNames[intdiv($index, count($givenNames)) % count($familyNames)],
                'nik' => sprintf(
                    '3204%02d%02d%02d%02d%04d',
                    2,
                    ($index % 28) + 1,
                    ($index % 12) + 1,
                    55 + ($index % 45),
                    3000 + $index,
                ),
                'no_hp' => '0821'.str_pad((string) (12000000 + $index * 7919), 8, '0', STR_PAD_LEFT),
                'user' => null,
            ];
        }

        return $identities;
    }

    private function receivedAt(CarbonImmutable $now): CarbonImmutable
    {
        $daysAgo = $this->random->getInt(0, self::PERIOD_DAYS - 1);

        if ($daysAgo === 0) {
            $latest = max(11, min(420, ($now->hour * 60) + $now->minute - 60));

            return $now->subMinutes($this->random->getInt(10, $latest));
        }

        return $now
            ->subDays($daysAgo)
            ->setTime(
                $this->random->getInt(8, 15),
                $this->random->getInt(0, 59),
                $this->random->getInt(0, 59),
            );
    }

    private function pickStatus(CarbonImmutable $receivedAt, CarbonImmutable $now): RequestStatus
    {
        $daysAgo = (int) $receivedAt->diffInDays($now);

        $weights = match (true) {
            $daysAgo >= 5 => [
                RequestStatus::Selesai->value => 82,
                RequestStatus::Ditolak->value => 7,
                RequestStatus::Dibatalkan->value => 5,
                RequestStatus::Diproses->value => 4,
                RequestStatus::Diterima->value => 2,
            ],
            $daysAgo >= 2 => [
                RequestStatus::Selesai->value => 65,
                RequestStatus::Ditolak->value => 7,
                RequestStatus::Dibatalkan->value => 5,
                RequestStatus::Diproses->value => 15,
                RequestStatus::Diterima->value => 8,
            ],
            $daysAgo >= 1 => [
                RequestStatus::Selesai->value => 40,
                RequestStatus::Ditolak->value => 5,
                RequestStatus::Dibatalkan->value => 3,
                RequestStatus::Diproses->value => 30,
                RequestStatus::Diterima->value => 22,
            ],
            default => [
                RequestStatus::Selesai->value => 10,
                RequestStatus::Ditolak->value => 3,
                RequestStatus::Dibatalkan->value => 2,
                RequestStatus::Diproses->value => 35,
                RequestStatus::Diterima->value => 50,
            ],
        };

        return RequestStatus::from($this->weightedKey($weights));
    }

    /**
     * Final states need enough elapsed time for their timestamps to stay in
     * the past, so very recent requests fall back to an active state.
     */
    private function feasibleStatus(
        RequestStatus $status,
        CarbonImmutable $receivedAt,
        CarbonImmutable $now,
    ): RequestStatus {
        $ageMinutes = (int) $receivedAt->diffInMinutes($now);

        if ($status === RequestStatus::Selesai && $ageMinutes < 180) {
            $status = RequestStatus::Diproses;
        }

        if ($status === RequestStatus::Diproses && $ageMinutes < 90) {
            return RequestStatus::Diterima;
        }

        if (in_array($status, [RequestStatus::Ditolak, RequestStatus::Dibatalkan], true) && $ageMinutes < 60) {
            return RequestStatus::Diterima;
        }

        return $status;
    }

    /**
     * @return array{
     *     status: RequestStatus,
     *     diproses_at: ?CarbonImmutable,
     *     selesai_at: ?CarbonImmutable,
     *     final_at: ?CarbonImmutable,
     *     catatan: ?string,
     *     late: bool
     * }
     */
    private function buildOutcome(
        RequestStatus $status,
        CarbonImmutable $receivedAt,
        CarbonImmutable $now,
        int $slaMinutes,
    ): array {
        $ageMinutes = (int) $receivedAt->diffInMinutes($now);

        $outcome = [
            'status' => $status,
            'diproses_at' => null,
            'selesai_at' => null,
            'final_at' => null,
            'catatan' => null,
            'late' => false,
        ];

        switch ($status) {
            case RequestStatus::Diproses:
                $outcome['diproses_at'] = $receivedAt->addMinutes(
                    $this->randomBetween(15, max(20, min($ageMinutes - 10, 480))),
                );
                break;

            case RequestStatus::Selesai:
                [$duration, $late] = $this->completionDuration($ageMinutes, $slaMinutes);

                $outcome['diproses_at'] = $receivedAt->addMinutes(
                    $this->randomBetween(15, max(20, min((int) floor($duration / 2), 480))),
                );
                $outcome['selesai_at'] = $receivedAt->addMinutes($duration);
                $outcome['final_at'] = $outcome['selesai_at'];
                $outcome['late'] = $late;
                break;

            case RequestStatus::Ditolak:
                $fromProcessing = $ageMinutes > 120 && $this->random->getInt(1, 100) <= 55;

                if ($fromProcessing) {
                    $processMinutes = $this->randomBetween(10, max(15, min($ageMinutes - 45, 240)));
                    $outcome['diproses_at'] = $receivedAt->addMinutes($processMinutes);
                    $decidedMinutes = $this->randomBetween(
                        $processMinutes + 10,
                        max($processMinutes + 15, $ageMinutes - 10),
                    );
                } else {
                    $decidedMinutes = $this->randomBetween(20, max(25, $ageMinutes - 10));
                }

                $outcome['final_at'] = $receivedAt->addMinutes($decidedMinutes);
                $outcome['catatan'] = $this->pick(self::REJECTION_NOTES);
                break;

            case RequestStatus::Dibatalkan:
                $outcome['final_at'] = $receivedAt->addMinutes(
                    $this->randomBetween(20, max(25, $ageMinutes - 10)),
                );
                $outcome['catatan'] = $this->pick(self::CANCELLATION_NOTES);
                break;

            case RequestStatus::PerluRevisi:
                $outcome['catatan'] = 'Foto KTP atau pas foto 3x4 belum sesuai ketentuan, mohon diperbaiki.';
                break;

            case RequestStatus::Diterima:
                break;
        }

        return $outcome;
    }

    /**
     * @return array{0: int, 1: bool} duration in minutes and whether it was late
     */
    private function completionDuration(int $ageMinutes, int $slaMinutes): array
    {
        $lateAttempt = $ageMinutes > $slaMinutes + 60 && $this->random->getInt(1, 100) <= 32;

        if ($lateAttempt) {
            $latest = min($ageMinutes - 15, $slaMinutes + (48 * 60));

            if ($latest >= $slaMinutes + 30) {
                return [$this->randomBetween($slaMinutes + 30, $latest), true];
            }
        }

        $latest = min($ageMinutes - 15, (int) floor($slaMinutes * 0.9));
        $latest = max(45, $latest);

        return [$this->randomBetween(45, $latest), false];
    }

    /**
     * @return array<string, int|string|null>
     */
    private function surveyRow(
        ServiceRequest $serviceRequest,
        User $resident,
        CarbonImmutable $completedAt,
        CarbonImmutable $now,
        bool $late,
    ): array {
        $speedWeights = $late
            ? [1 => 2, 2 => 12, 3 => 30, 4 => 36, 5 => 20]
            : [3 => 5, 4 => 45, 5 => 50];
        $friendlinessWeights = [2 => 3, 3 => 10, 4 => 40, 5 => 47];
        $clarityWeights = [2 => 3, 3 => 8, 4 => 42, 5 => 47];

        $speed = (int) $this->weightedKey($speedWeights);
        $friendliness = (int) $this->weightedKey($friendlinessWeights);
        $clarity = (int) $this->weightedKey($clarityWeights);

        $submittedAt = $completedAt->addMinutes(
            $this->randomBetween(5, max(10, min(72 * 60, (int) $completedAt->diffInMinutes($now) - 5))),
        );

        return [
            'permohonan_id' => $serviceRequest->getKey(),
            'user_id' => $resident->getKey(),
            'rating_kecepatan' => $speed,
            'rating_keramahan' => $friendliness,
            'rating_kejelasan' => $clarity,
            'skor_rata' => SatisfactionSurvey::averageScore($speed, $friendliness, $clarity),
            'komentar' => $this->surveyComment($late),
            'created_at' => $submittedAt->format('Y-m-d H:i:s'),
            'updated_at' => $submittedAt->format('Y-m-d H:i:s'),
        ];
    }

    private function surveyComment(bool $late): ?string
    {
        if ($this->random->getInt(1, 100) <= 35) {
            return null;
        }

        return $this->pick($late ? self::LATE_SURVEY_COMMENTS : self::SURVEY_COMMENTS);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function statusLogRow(
        ServiceRequest $serviceRequest,
        ?RequestStatus $from,
        RequestStatus $to,
        User $actor,
        ?string $note,
        CarbonImmutable $at,
    ): array {
        return [
            'permohonan_id' => $serviceRequest->getKey(),
            'status_dari' => $from?->value,
            'status_ke' => $to->value,
            'diubah_oleh' => $actor->getKey(),
            'catatan' => $note,
            'created_at' => $at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<string, int>  $sequences
     */
    private function nextNumber(CarbonImmutable $receivedAt, array &$sequences): string
    {
        $date = $receivedAt->format('Ymd');
        $sequences[$date] = ($sequences[$date] ?? 0) + 1;

        return ServiceRequestRules::number($receivedAt, $sequences[$date]);
    }

    private function purposeFor(string $kode): string
    {
        return $this->pick(self::PURPOSES[$kode] ?? ['Keperluan administrasi']);
    }

    private function duplicateKey(string $nik, LetterType $letterType, CarbonImmutable $receivedAt): string
    {
        return $nik.'|'.$letterType->getKey().'|'.$receivedAt->format('Y-m-d H:i:s');
    }

    private function residentNik(int $index): string
    {
        return sprintf(
            '3204%02d%02d%02d%02d%04d',
            1,
            ($index % 28) + 1,
            ($index % 12) + 1,
            68 + ($index % 30),
            1000 + $index,
        );
    }

    private function residentPhone(int $index): string
    {
        return '0813'.str_pad((string) (10000000 + $index * 137), 8, '0', STR_PAD_LEFT);
    }

    private function randomBetween(int $min, int $max): int
    {
        if ($max <= $min) {
            return max(1, $min);
        }

        return $this->random->getInt($min, $max);
    }

    /**
     * @param  non-empty-list<mixed>  $items
     */
    private function pick(array $items): mixed
    {
        $key = $this->random->pickArrayKeys($items, 1)[0];

        return $items[$key];
    }

    /**
     * @param  array<string|int, int>  $weights
     */
    private function weightedKey(array $weights): string|int
    {
        $roll = $this->random->getInt(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }
}
