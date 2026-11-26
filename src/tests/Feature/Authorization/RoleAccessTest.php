<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('guards each area by role', function (UserRole $role, array $allowedPaths, array $forbiddenPaths): void {
    $user = User::factory()->create(['role' => $role]);

    foreach ($allowedPaths as $path) {
        $this->actingAs($user)->get($path)->assertOk();
    }

    foreach ($forbiddenPaths as $path) {
        $this->actingAs($user)->get($path)->assertForbidden();
    }
})->with([
    'admin' => [
        UserRole::Admin,
        ['/dashboard', '/permohonan', '/permohonan/create', '/rekap', '/impor', '/jenis-surat', '/pengguna'],
        ['/permohonan-saya', '/permohonan-saya/create'],
    ],
    'perangkat desa' => [
        UserRole::PerangkatDesa,
        ['/dashboard', '/permohonan', '/permohonan/create', '/rekap', '/impor'],
        ['/permohonan-saya', '/permohonan-saya/create', '/jenis-surat', '/pengguna'],
    ],
    'kepala desa' => [
        UserRole::KepalaDesa,
        ['/dashboard', '/permohonan', '/rekap'],
        ['/permohonan/create', '/impor', '/permohonan-saya', '/permohonan-saya/create', '/jenis-surat', '/pengguna'],
    ],
    'warga' => [
        UserRole::Warga,
        ['/permohonan-saya', '/permohonan-saya/create'],
        ['/dashboard', '/permohonan', '/permohonan/create', '/rekap', '/impor', '/jenis-surat', '/pengguna'],
    ],
]);

it('sends guests to login for every protected area', function (string $path): void {
    $this->get($path)->assertRedirect('/login');
})->with([
    '/dashboard',
    '/permohonan',
    '/permohonan/create',
    '/permohonan-saya',
    '/permohonan-saya/create',
    '/rekap',
    '/impor',
    '/jenis-surat',
    '/pengguna',
]);
