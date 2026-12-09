<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceRequest>
 */
class ServiceRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nomor' => null,
            'user_id' => null,
            'nama_pemohon' => fake()->name(),
            'nik_pemohon' => fake()->numerify('3204############'),
            'no_hp_pemohon' => fake()->numerify('08##########'),
            'jenis_surat_id' => LetterType::factory(),
            'keterangan' => fake()->sentence(),
            'status' => RequestStatus::Diterima,
            'sumber' => RequestSource::Manual,
            'petugas_id' => null,
            'verifikasi_umum_status' => VerificationStatus::Menunggu,
            'diterima_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'diproses_at' => null,
            'selesai_at' => null,
            'due_at' => null,
            'catatan' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ServiceRequest $serviceRequest): void {
            if ($serviceRequest->diterima_at === null) {
                return;
            }

            // Factory rows must obey the same invariants as the creation action (T07).
            if ($serviceRequest->nomor === null) {
                $serviceRequest->nomor = sprintf(
                    'SD-%s-%04d',
                    $serviceRequest->diterima_at->format('Ymd'),
                    fake()->unique()->numberBetween(1, 9999),
                );
            }

            if ($serviceRequest->due_at === null) {
                $serviceRequest->due_at = $serviceRequest->diterima_at
                    ->copy()
                    ->addHours($serviceRequest->letterType->sla_jam);
            }

            if ($serviceRequest->bidang === null) {
                $serviceRequest->bidang = $serviceRequest->letterType->bidang;
            }

            if ($serviceRequest->desa_id === null && $serviceRequest->user_id !== null) {
                $serviceRequest->desa_id = $serviceRequest->user?->desa_id;
            }

            if ($serviceRequest->status === RequestStatus::Diproses && $serviceRequest->diproses_at === null) {
                $serviceRequest->diproses_at = $serviceRequest->diterima_at->copy()->addHour();
            }

            if ($serviceRequest->status === RequestStatus::Selesai) {
                $serviceRequest->diproses_at ??= $serviceRequest->diterima_at->copy()->addHour();
                $serviceRequest->selesai_at ??= $serviceRequest->diproses_at->copy()->addHour();
            }
        });
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'desa_id' => $user->desa_id,
            'nama_pemohon' => $user->name,
            'nik_pemohon' => $user->nik ?? fake()->numerify('3204############'),
            'no_hp_pemohon' => $user->no_hp,
            'alamat_pemohon' => $user->alamat,
        ]);
    }

    public function forVillage(Village $village): static
    {
        return $this->state(fn (array $attributes) => [
            'desa_id' => $village->id,
        ]);
    }

    public function diproses(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::Diproses,
            'petugas_id' => User::factory()->perangkatDesa(),
        ]);
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::Selesai,
            'petugas_id' => User::factory()->perangkatDesa(),
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::Ditolak,
            'petugas_id' => User::factory()->perangkatDesa(),
            'catatan' => 'Persyaratan belum lengkap.',
        ]);
    }

    public function dibatalkan(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RequestStatus::Dibatalkan,
            'catatan' => 'Dibatalkan oleh pemohon.',
        ]);
    }
}
