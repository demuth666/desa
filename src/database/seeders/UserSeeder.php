<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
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
                'no_hp' => '081200000001',
            ],
            [
                'name' => 'Hendra Wijaya',
                'email' => 'kepala-desa@simpel-desa.test',
                'role' => UserRole::KepalaDesa,
                'no_hp' => '081200000002',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'perangkat1@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'no_hp' => '081200000003',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'perangkat2@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'no_hp' => '081200000004',
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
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
