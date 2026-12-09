<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

it('shares navigation items according to the user role', function (string $roleValue, array $titles, string $homeRoute): void {
    $role = UserRole::from($roleValue);
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route($homeRoute))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.role', $role->value)
            ->where('auth.user.role_label', $role->label())
            ->where('navigation.home', route($homeRoute, absolute: false))
            ->where('navigation.items', fn (Collection $items): bool => $items->pluck('title')->all() === $titles)
        );
})->with([
    'admin' => [
        UserRole::Admin->value,
        ['Dashboard', 'Permohonan', 'Input manual', 'Rekap', 'Impor CSV', 'Desa', 'Jenis surat', 'Pengguna'],
        'dashboard',
    ],
    'perangkat desa' => [
        UserRole::PerangkatDesa->value,
        ['Dashboard', 'Permohonan', 'Input manual', 'Rekap', 'Impor CSV'],
        'dashboard',
    ],
    'kepala desa' => [
        UserRole::KepalaDesa->value,
        ['Dashboard', 'Permohonan', 'Rekap'],
        'dashboard',
    ],
    'warga' => [
        UserRole::Warga->value,
        ['Permohonan saya', 'Ajukan permohonan'],
        'permohonan-saya.index',
    ],
]);

it('redirects each role to its home after login', function (string $roleValue, string $homeRoute): void {
    $user = User::factory()->create(['role' => UserRole::from($roleValue)]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route($homeRoute, absolute: false));
})->with([
    'admin' => [UserRole::Admin->value, 'dashboard'],
    'perangkat desa' => [UserRole::PerangkatDesa->value, 'dashboard'],
    'kepala desa' => [UserRole::KepalaDesa->value, 'dashboard'],
    'warga' => [UserRole::Warga->value, 'permohonan-saya.index'],
]);

it('renders a placeholder page for every navigation item', function (string $roleValue, string $path, string $component): void {
    $role = UserRole::from($roleValue);
    $user = User::factory()->create(['role' => $role]);

    expect(file_exists(resource_path("js/pages/{$component}.tsx")))->toBeTrue();

    $this->actingAs($user)
        ->get($path)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component, false)
        );
})->with([
    'daftar permohonan' => [UserRole::Admin->value, '/permohonan', 'permohonan/index'],
    'input manual' => [UserRole::PerangkatDesa->value, '/permohonan/create', 'permohonan/create'],
    'permohonan saya' => [UserRole::Warga->value, '/permohonan-saya', 'permohonan-saya/index'],
    'ajukan permohonan' => [UserRole::Warga->value, '/permohonan-saya/create', 'permohonan-saya/create'],
    'rekap' => [UserRole::KepalaDesa->value, '/rekap', 'rekap/index'],
    'impor csv' => [UserRole::PerangkatDesa->value, '/impor', 'impor/index'],
    'desa' => [UserRole::Admin->value, '/desa', 'desa/index'],
    'jenis surat' => [UserRole::Admin->value, '/jenis-surat', 'jenis-surat/index'],
    'pengguna' => [UserRole::Admin->value, '/pengguna', 'pengguna/index'],
]);
