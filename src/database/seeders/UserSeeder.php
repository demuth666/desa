<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\VillageDivision;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $villages = Village::query()->get()->keyBy('kode');
        $sukamaju = $villages->get('SUKAMAJU');
        $mekarsari = $villages->get('MEKARSARI');
        $cibiru = $villages->get('CIBIRU');

        $accounts = [
            // Admin global (tidak terikat satu desa)
            [
                'name' => 'Admin Sistem',
                'email' => 'admin@simpel-desa.test',
                'role' => UserRole::Admin,
                'bidang' => null,
                'desa' => null,
                'no_hp' => '081200000001',
                'alamat' => 'Kantor Kecamatan',
            ],

            // Desa Sukamaju
            [
                'name' => 'Hendra Wijaya',
                'email' => 'kepala-desa@simpel-desa.test',
                'role' => UserRole::KepalaDesa,
                'bidang' => null,
                'desa' => $sukamaju,
                'no_hp' => '081200000002',
                'alamat' => 'Kantor Desa Sukamaju',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'perangkat1@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'bidang' => null,
                'desa' => $sukamaju,
                'no_hp' => '081200000003',
                'alamat' => 'Kantor Desa Sukamaju',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'perangkat2@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'bidang' => null,
                'desa' => $sukamaju,
                'no_hp' => '081200000004',
                'alamat' => 'Kantor Desa Sukamaju',
            ],
            [
                'name' => 'Dewi Anggraini',
                'email' => 'bidang-umum@simpel-desa.test',
                'role' => UserRole::BidangUmum,
                'bidang' => VillageDivision::Umum,
                'desa' => $sukamaju,
                'no_hp' => '081200000005',
                'alamat' => 'Kantor Desa Sukamaju',
            ],
            [
                'name' => 'Agus Setiawan',
                'email' => 'admin-pemerintahan@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pemerintahan,
                'desa' => $sukamaju,
                'no_hp' => '081200000006',
                'alamat' => 'Kantor Desa Sukamaju',
            ],
            [
                'name' => 'Rina Marlina',
                'email' => 'admin-kesra@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Kesejahteraan,
                'desa' => $sukamaju,
                'no_hp' => '081200000007',
                'alamat' => 'Kantor Desa Sukamaju',
            ],
            [
                'name' => 'Dedi Kurniawan',
                'email' => 'admin-pelayanan@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pelayanan,
                'desa' => $sukamaju,
                'no_hp' => '081200000008',
                'alamat' => 'Kantor Desa Sukamaju',
            ],

            // Desa Mekarsari
            [
                'name' => 'Taufik Hidayat',
                'email' => 'kepala-desa.mekarsari@simpel-desa.test',
                'role' => UserRole::KepalaDesa,
                'bidang' => null,
                'desa' => $mekarsari,
                'no_hp' => '081200000102',
                'alamat' => 'Kantor Desa Mekarsari',
            ],
            [
                'name' => 'Novianti Putri',
                'email' => 'perangkat.mekarsari@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'bidang' => null,
                'desa' => $mekarsari,
                'no_hp' => '081200000103',
                'alamat' => 'Kantor Desa Mekarsari',
            ],
            [
                'name' => 'Yudi Pratama',
                'email' => 'bidang-umum.mekarsari@simpel-desa.test',
                'role' => UserRole::BidangUmum,
                'bidang' => VillageDivision::Umum,
                'desa' => $mekarsari,
                'no_hp' => '081200000105',
                'alamat' => 'Kantor Desa Mekarsari',
            ],
            [
                'name' => 'Eko Saputra',
                'email' => 'kasi-pemerintahan.mekarsari@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pemerintahan,
                'desa' => $mekarsari,
                'no_hp' => '081200000106',
                'alamat' => 'Kantor Desa Mekarsari',
            ],
            [
                'name' => 'Sri Mulyani',
                'email' => 'kasi-pelayanan.mekarsari@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pelayanan,
                'desa' => $mekarsari,
                'no_hp' => '081200000107',
                'alamat' => 'Kantor Desa Mekarsari',
            ],
            [
                'name' => 'Wawan Hermawan',
                'email' => 'kasi-kesra.mekarsari@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Kesejahteraan,
                'desa' => $mekarsari,
                'no_hp' => '081200000108',
                'alamat' => 'Kantor Desa Mekarsari',
            ],

            // Desa Cibiru
            [
                'name' => 'Dadang Supriadi',
                'email' => 'kepala-desa.cibiru@simpel-desa.test',
                'role' => UserRole::KepalaDesa,
                'bidang' => null,
                'desa' => $cibiru,
                'no_hp' => '081200000202',
                'alamat' => 'Kantor Desa Cibiru',
            ],
            [
                'name' => 'Lia Kartika',
                'email' => 'perangkat.cibiru@simpel-desa.test',
                'role' => UserRole::PerangkatDesa,
                'bidang' => null,
                'desa' => $cibiru,
                'no_hp' => '081200000203',
                'alamat' => 'Kantor Desa Cibiru',
            ],
            [
                'name' => 'Rizal Fauzi',
                'email' => 'bidang-umum.cibiru@simpel-desa.test',
                'role' => UserRole::BidangUmum,
                'bidang' => VillageDivision::Umum,
                'desa' => $cibiru,
                'no_hp' => '081200000205',
                'alamat' => 'Kantor Desa Cibiru',
            ],
            [
                'name' => 'Irfan Hakim',
                'email' => 'kasi-pemerintahan.cibiru@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pemerintahan,
                'desa' => $cibiru,
                'no_hp' => '081200000206',
                'alamat' => 'Kantor Desa Cibiru',
            ],
            [
                'name' => 'Nadia Permata',
                'email' => 'kasi-pelayanan.cibiru@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Pelayanan,
                'desa' => $cibiru,
                'no_hp' => '081200000207',
                'alamat' => 'Kantor Desa Cibiru',
            ],
            [
                'name' => 'Fajar Nugroho',
                'email' => 'kasi-kesra.cibiru@simpel-desa.test',
                'role' => UserRole::AdminBidang,
                'bidang' => VillageDivision::Kesejahteraan,
                'desa' => $cibiru,
                'no_hp' => '081200000208',
                'alamat' => 'Kantor Desa Cibiru',
            ],
        ];

        foreach ($accounts as $account) {
            /** @var Village|null $village */
            $village = $account['desa'];

            User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'bidang' => $account['bidang'],
                    'desa_id' => $village?->getKey(),
                    'nik' => null,
                    'no_hp' => $account['no_hp'],
                    'alamat' => $account['alamat'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
