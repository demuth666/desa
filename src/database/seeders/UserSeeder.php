<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\VillageDivision;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Admin Desa',
                'email' => 'admin@simpel-desa.test',
                'role' => UserRole::Admin,
                'bidang' => null,
                'no_hp' => '081200000001',
            ],
            [
                'name' => 'Hendra Wijaya',
                'email' => 'kepala-desa@simpel-desa.test',
                'role' => UserRole::KepalaDesa,
                'bidang' => null,
                'no_hp' => '081200000002',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'perangkat1@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'bidang' => null,
                'no_hp' => '081200000003',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'perangkat2@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'bidang' => null,
                'no_hp' => '081200000004',
            ],
            [
                'name' => 'Dewi Anggraini',
                'email' => 'bidang-umum@simpel-desa.test',
                'role' => UserRole::BidangUmum,
                'bidang' => VillageDivision::Umum,
                'no_hp' => '081200000005',
            ],
            [
                'name' => 'Agus Setiawan',
                'email' => 'admin-pemerintahan@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pemerintahan,
                'no_hp' => '081200000006',
            ],
            [
                'name' => 'Rina Marlina',
                'email' => 'admin-kesra@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Kesejahteraan,
                'no_hp' => '081200000007',
            ],
            [
                'name' => 'Dedi Kurniawan',
                'email' => 'admin-pelayanan@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pelayanan,
                'no_hp' => '081200000008',
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'bidang' => $account['bidang'],
                    'nik' => null,
                    'no_hp' => $account['no_hp'],
                    'alamat' => 'Kantor Desa',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
