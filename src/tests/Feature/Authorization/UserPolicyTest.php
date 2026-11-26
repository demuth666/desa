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
        ->and(Gate::forUser($user)->allows('update', $target))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, false],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, false],
]);
