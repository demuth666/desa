<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('shows managed users with masked nik and history flags', function (): void {
    $admin = User::factory()->admin()->create([
        'name' => 'Admin Desa',
        'email' => 'admin@simpel-desa.test',
    ]);
    User::factory()->perangkatDesa()->inactive()->create([
        'name' => 'Budi Santoso',
        'email' => 'budi@simpel-desa.test',
        'no_hp' => '081200000002',
    ]);
    $warga = User::factory()->warga()->create([
        'name' => 'Ayu Lestari',
        'email' => 'ayu@example.test',
        'nik' => '3204010101010001',
        'no_hp' => '081200000003',
    ]);

    ServiceRequest::factory()->create(['user_id' => $warga->id]);

    $this->actingAs($admin)
        ->get(route('pengguna.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pengguna/index', false)
            ->has('users', 3)
            ->where('users.0.name', 'Admin Desa')
            ->where('users.0.role', UserRole::Admin->value)
            ->where('users.0.role_label', 'Admin')
            ->where('users.0.is_active', true)
            ->where('users.0.has_history', false)
            ->where('users.1.name', 'Budi Santoso')
            ->where('users.1.role', UserRole::PerangkatDesa->value)
            ->where('users.1.is_active', false)
            ->where('users.1.nik_tersamar', '-')
            ->where('users.1.has_history', false)
            ->where('users.2.name', 'Ayu Lestari')
            ->where('users.2.role', UserRole::Warga->value)
            ->where('users.2.nik_tersamar', '3204********0001')
            ->where('users.2.no_hp', '081200000003')
            ->where('users.2.has_history', true));
});

it('lets the admin create a staff account with a normalized email', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('pengguna.store'), [
            'name' => 'Rina Kusuma',
            'email' => 'RINA@Example.test',
            'role' => UserRole::PerangkatDesa->value,
            'no_hp' => '081200000010',
            'alamat' => 'Kantor Desa',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    $user = User::query()->where('email', 'rina@example.test')->firstOrFail();

    expect($user->name)->toBe('Rina Kusuma')
        ->and($user->role)->toBe(UserRole::PerangkatDesa)
        ->and($user->is_active)->toBeTrue()
        ->and($user->nik)->toBeNull()
        ->and($user->no_hp)->toBe('081200000010')
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();
});

it('requires a nik when the admin creates a warga account', function (): void {
    $admin = User::factory()->admin()->create();

    $payload = [
        'name' => 'Ayu Lestari',
        'email' => 'ayu@example.test',
        'role' => UserRole::Warga->value,
        'no_hp' => '081200000011',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ];

    $this->actingAs($admin)
        ->post(route('pengguna.store'), $payload)
        ->assertSessionHasErrors(['nik']);

    $this->assertDatabaseMissing('users', ['email' => 'ayu@example.test']);

    $this->actingAs($admin)
        ->post(route('pengguna.store'), [...$payload, 'nik' => '3204010101010002'])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'email' => 'ayu@example.test',
        'role' => UserRole::Warga->value,
        'nik' => '3204010101010002',
    ]);
});

it('rejects duplicate emails and niks when creating a user', function (): void {
    $admin = User::factory()->admin()->create();
    $existing = User::factory()->warga()->create([
        'email' => 'sudah@example.test',
        'nik' => '3204010101010003',
    ]);

    $this->actingAs($admin)
        ->post(route('pengguna.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'sudah@example.test',
            'role' => UserRole::Warga->value,
            'nik' => '3204010101010004',
            'no_hp' => '081200000012',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
        ->assertSessionHasErrors(['email']);

    $this->actingAs($admin)
        ->post(route('pengguna.store'), [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.test',
            'role' => UserRole::Warga->value,
            'nik' => $existing->nik,
            'no_hp' => '081200000012',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
        ->assertSessionHasErrors(['nik']);
});

it('lets the admin update a user and change the role', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->warga()->create([
        'name' => 'Ayu Lestari',
        'email' => 'ayu@example.test',
        'nik' => '3204010101010005',
    ]);

    $this->actingAs($admin)
        ->put(route('pengguna.update', $user), [
            'name' => 'Ayu Lestari Putri',
            'email' => 'AYU.BARU@example.test',
            'role' => UserRole::PerangkatDesa->value,
            'no_hp' => '081200000013',
            'alamat' => 'Dusun Sukamaju',
        ])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    $user->refresh();

    expect($user->name)->toBe('Ayu Lestari Putri')
        ->and($user->email)->toBe('ayu.baru@example.test')
        ->and($user->role)->toBe(UserRole::PerangkatDesa)
        ->and($user->nik)->toBe('3204010101010005')
        ->and($user->no_hp)->toBe('081200000013')
        ->and($user->alamat)->toBe('Dusun Sukamaju');
});

it('lets the admin replace a nik and requires one when promoting a staff account to warga', function (): void {
    $admin = User::factory()->admin()->create();
    $warga = User::factory()->warga()->create(['nik' => '3204010101010007']);
    $staff = User::factory()->perangkatDesa()->create(['nik' => null]);

    $this->actingAs($admin)
        ->put(route('pengguna.update', $warga), [
            'name' => $warga->name,
            'email' => $warga->email,
            'role' => UserRole::Warga->value,
            'nik' => '3204010101010008',
            'no_hp' => $warga->no_hp,
        ])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    expect($warga->refresh()->nik)->toBe('3204010101010008');

    $this->actingAs($admin)
        ->put(route('pengguna.update', $staff), [
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => UserRole::Warga->value,
            'no_hp' => '081200000016',
        ])
        ->assertSessionHasErrors(['nik']);

    expect($staff->refresh()->role)->toBe(UserRole::PerangkatDesa);
});

it('keeps the admin from changing or deactivating their own account', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('pengguna.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::Warga->value,
            'no_hp' => $admin->no_hp,
            'alamat' => $admin->alamat,
        ])
        ->assertSessionHasErrors(['role']);

    $this->actingAs($admin)
        ->patch(route('pengguna.update-status', $admin), ['is_active' => false])
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->delete(route('pengguna.destroy', $admin))
        ->assertSessionHas('error');

    expect($admin->refresh()->role)->toBe(UserRole::Admin)
        ->and($admin->is_active)->toBeTrue();

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

it('lets the admin deactivate and reactivate another user', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->warga()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->patch(route('pengguna.update-status', $user), ['is_active' => false])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    expect($user->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('pengguna.update-status', $user), ['is_active' => true])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    expect($user->refresh()->is_active)->toBeTrue();
});

it('lets the admin reset a user password', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->warga()->create();

    $this->actingAs($admin)
        ->patch(route('pengguna.reset-password', $user), [
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    expect(Hash::check('sandi-baru-123', $user->refresh()->password))->toBeTrue();
});

it('deletes a user without history but keeps a user with history', function (): void {
    $admin = User::factory()->admin()->create();
    $unused = User::factory()->warga()->create();
    $withHistory = User::factory()->warga()->create();
    ServiceRequest::factory()->create(['user_id' => $withHistory->id]);

    $this->actingAs($admin)
        ->delete(route('pengguna.destroy', $unused))
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('users', ['id' => $unused->id]);

    $this->actingAs($admin)
        ->delete(route('pengguna.destroy', $withHistory))
        ->assertRedirect(route('pengguna.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('users', ['id' => $withHistory->id]);
});

it('forbids non-admin roles from managing users', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $target = User::factory()->warga()->create();

    $updatePayload = [
        'name' => 'Nama Baru',
        'email' => 'baru@example.test',
        'role' => UserRole::Warga->value,
        'no_hp' => '081200000014',
    ];

    $this->actingAs($user)->get(route('pengguna.index'))->assertForbidden();
    $this->actingAs($user)->post(route('pengguna.store'), [
        'name' => 'Pengguna Baru',
        'email' => 'pengguna-baru@example.test',
        'role' => UserRole::Warga->value,
        'nik' => '3204010101010006',
        'no_hp' => '081200000015',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertForbidden();
    $this->actingAs($user)->put(route('pengguna.update', $target), $updatePayload)->assertForbidden();
    $this->actingAs($user)->patch(route('pengguna.update-status', $target), ['is_active' => false])->assertForbidden();
    $this->actingAs($user)->patch(route('pengguna.reset-password', $target), [
        'password' => 'sandi-baru-123',
        'password_confirmation' => 'sandi-baru-123',
    ])->assertForbidden();
    $this->actingAs($user)->delete(route('pengguna.destroy', $target))->assertForbidden();

    expect($target->refresh()->is_active)->toBeTrue();
    $this->assertDatabaseHas('users', ['id' => $target->id]);
})->with([
    'perangkat desa' => [UserRole::PerangkatDesa],
    'kepala desa' => [UserRole::KepalaDesa],
    'warga' => [UserRole::Warga],
]);
