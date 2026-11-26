<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $letterTypes = [
            ['kode' => 'PENGANTAR_KTP_KK', 'nama' => 'Surat Pengantar KTP/KK', 'sla_jam' => 24],
            ['kode' => 'DOMISILI', 'nama' => 'Surat Keterangan Domisili', 'sla_jam' => 24],
            ['kode' => 'USAHA', 'nama' => 'Surat Keterangan Usaha', 'sla_jam' => 48],
            ['kode' => 'SKTM', 'nama' => 'Surat Keterangan Tidak Mampu', 'sla_jam' => 48],
            ['kode' => 'BELUM_MENIKAH', 'nama' => 'Surat Keterangan Belum Menikah', 'sla_jam' => 24],
            ['kode' => 'PENGANTAR_SKCK', 'nama' => 'Surat Pengantar SKCK', 'sla_jam' => 24],
            ['kode' => 'TANAH_BANGUNAN', 'nama' => 'Surat Keterangan Tanah/Bangunan', 'sla_jam' => 72],
            ['kode' => 'AHLI_WARIS', 'nama' => 'Surat Keterangan Ahli Waris', 'sla_jam' => 72],
            ['kode' => 'BEDA_NAMA', 'nama' => 'Surat Keterangan Beda Nama', 'sla_jam' => 48],
            // PRD 4.1 menggabungkan kedua layanan menjadi satu jenis surat.
            // Dipakai SLA kelompok Sedang (48 jam) sesuai keputusan pengguna.
            ['kode' => 'PENGHASILAN_SERBAGUNA', 'nama' => 'Surat Keterangan Penghasilan dan Serbaguna', 'sla_jam' => 48],
            ['kode' => 'KEHILANGAN_KEBAKARAN', 'nama' => 'Surat Keterangan Kehilangan dan Kebakaran', 'sla_jam' => 24],
            ['kode' => 'LUAR_KOTA', 'nama' => 'Surat Keterangan Berada di Luar Kota', 'sla_jam' => 24],
        ];

        foreach ($letterTypes as $letterType) {
            LetterType::query()->firstOrCreate(
                ['kode' => $letterType['kode']],
                [
                    'nama' => $letterType['nama'],
                    'sla_jam' => $letterType['sla_jam'],
                    'is_active' => true,
                ],
            );
        }
    }
}
