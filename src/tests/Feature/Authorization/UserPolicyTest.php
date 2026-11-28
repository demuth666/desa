<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('lets only admin manage users', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);
    $target = User::factory()->create();

    expect(Gate::forUser($user)->allows('viewAny', User::class))->toBe($expected)
        ->and(Gate::forUser($user)->allows('create', User::class))->toBe($expected)
        ->and(Gate::forUser($user)->allows('view', $target))->toBe($expected)
        ->and(Gate::forUser($user)->allows('update', $target))->toBe($expected)
        ->and(Gate::forUser($user)->allows('changeRole', $target))->toBe($expected)
        ->and(Gate::forUser($user)->allows('deactivate', $target))->toBe($expected)
        ->and(Gate::forUser($user)->allows('delete', $target))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, false],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, false],
]);

it('prevents an admin from changing, deactivating, or deleting their own account through policy', function (): void {
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows('changeRole', $admin))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('deactivate', $admin))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $admin))->toBeFalse();
});
