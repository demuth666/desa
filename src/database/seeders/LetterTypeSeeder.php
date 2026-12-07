<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PhotoBackground;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $letterTypes = [
            [
                'kode' => 'PENGANTAR_KTP_KK',
                'nama' => 'Surat Pengantar KTP/KK',
                'sla_jam' => 24,
                'bidang' => VillageDivision::Pelayanan,
                'warna_pas_foto' => PhotoBackground::Bebas,
                'dokumen_persyaratan' => ['Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'DOMISILI',
                'nama' => 'Surat Keterangan Domisili',
                'sla_jam' => 24,
                'bidang' => VillageDivision::Pemerintahan,
                'warna_pas_foto' => PhotoBackground::Biru,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'USAHA',
                'nama' => 'Surat Keterangan Usaha',
                'sla_jam' => 48,
                'bidang' => VillageDivision::Kesejahteraan,
                'warna_pas_foto' => PhotoBackground::TidakPerlu,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW', 'Foto Tempat Usaha'],
            ],
            [
                'kode' => 'SKTM',
                'nama' => 'Surat Keterangan Tidak Mampu',
                'sla_jam' => 48,
                'bidang' => VillageDivision::Kesejahteraan,
                'warna_pas_foto' => PhotoBackground::TidakPerlu,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'BELUM_MENIKAH',
                'nama' => 'Surat Keterangan Belum Menikah',
                'sla_jam' => 24,
                'bidang' => VillageDivision::Pelayanan,
                'warna_pas_foto' => PhotoBackground::Biru,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'PENGANTAR_SKCK',
                'nama' => 'Surat Pengantar SKCK',
                'sla_jam' => 24,
                'bidang' => VillageDivision::Pemerintahan,
                'warna_pas_foto' => PhotoBackground::Merah,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW', 'Pas Foto 3x4'],
            ],
            [
                'kode' => 'TANAH_BANGUNAN',
                'nama' => 'Surat Keterangan Tanah/Bangunan',
                'sla_jam' => 72,
                'bidang' => VillageDivision::Pemerintahan,
                'warna_pas_foto' => PhotoBackground::TidakPerlu,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Bukti Kepemilikan Tanah / SPPT PBB', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'AHLI_WARIS',
                'nama' => 'Surat Keterangan Ahli Waris',
                'sla_jam' => 72,
                'bidang' => VillageDivision::Pemerintahan,
                'warna_pas_foto' => PhotoBackground::TidakPerlu,
                'dokumen_persyaratan' => ['KTP Ahli Waris', 'Kartu Keluarga (KK)', 'Akta / Surat Keterangan Kematian', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'BEDA_NAMA',
                'nama' => 'Surat Keterangan Beda Nama',
                'sla_jam' => 48,
                'bidang' => VillageDivision::Pelayanan,
                'warna_pas_foto' => PhotoBackground::Biru,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Dokumen Pembanding (Ijazah / Akta / Buku Nikah)'],
            ],
            // PRD 4.1 menggabungkan kedua layanan menjadi satu jenis surat.
            // Dipakai SLA kelompok Sedang (48 jam) sesuai keputusan pengguna.
            [
                'kode' => 'PENGHASILAN_SERBAGUNA',
                'nama' => 'Surat Keterangan Penghasilan dan Serbaguna',
                'sla_jam' => 48,
                'bidang' => VillageDivision::Kesejahteraan,
                'warna_pas_foto' => PhotoBackground::TidakPerlu,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'KEHILANGAN_KEBAKARAN',
                'nama' => 'Surat Keterangan Kehilangan dan Kebakaran',
                'sla_jam' => 24,
                'bidang' => VillageDivision::Umum,
                'warna_pas_foto' => PhotoBackground::TidakPerlu,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
            [
                'kode' => 'LUAR_KOTA',
                'nama' => 'Surat Keterangan Berada di Luar Kota',
                'sla_jam' => 24,
                'bidang' => VillageDivision::Umum,
                'warna_pas_foto' => PhotoBackground::Merah,
                'dokumen_persyaratan' => ['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
            ],
        ];

        foreach ($letterTypes as $letterType) {
            LetterType::query()->firstOrCreate(
                ['kode' => $letterType['kode']],
                [
                    'nama' => $letterType['nama'],
                    'sla_jam' => $letterType['sla_jam'],
                    'bidang' => $letterType['bidang'],
                    'warna_pas_foto' => $letterType['warna_pas_foto'],
                    'dokumen_persyaratan' => $letterType['dokumen_persyaratan'],
                    'is_active' => true,
                ],
            );
        }
    }
}
