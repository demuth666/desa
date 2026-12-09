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
        User::query()->firstOrCreate(
            ['email' => 'admin@simpel-desa.test'],
            [
                'name' => 'Admin Sistem',
                'password' => 'password',
                'role' => UserRole::Admin,
                'bidang' => null,
                'desa_id' => null,
                'nik' => null,
                'no_hp' => '081200000001',
                'alamat' => 'Kantor Kecamatan',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
