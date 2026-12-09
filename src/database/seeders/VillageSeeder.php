<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Village;
use Illuminate\Database\Seeder;

class VillageSeeder extends Seeder
{
    public function run(): void
    {
        $villages = [
            [
                'kode' => 'SUKAMAJU',
                'nama' => 'Desa Sukamaju',
                'kecamatan' => 'Kecamatan Tanjungsari',
            ],
            [
                'kode' => 'MEKARSARI',
                'nama' => 'Desa Mekarsari',
                'kecamatan' => 'Kecamatan Tanjungsari',
            ],
            [
                'kode' => 'CIBIRU',
                'nama' => 'Desa Cibiru',
                'kecamatan' => 'Kecamatan Sukasari',
            ],
        ];

        foreach ($villages as $village) {
            Village::query()->firstOrCreate(
                ['kode' => $village['kode']],
                [
                    'nama' => $village['nama'],
                    'kecamatan' => $village['kecamatan'],
                    'is_active' => true,
                ],
            );
        }
    }
}
