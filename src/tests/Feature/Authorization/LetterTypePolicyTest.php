<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('lets every role read letter types and SLA values', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $letterType = LetterType::factory()->create();

    expect(Gate::forUser($user)->allows('viewAny', LetterType::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', $letterType))->toBeTrue();
})->with([
    'admin' => [UserRole::Admin],
    'perangkat desa' => [UserRole::PerangkatDesa],
    'kepala desa' => [UserRole::KepalaDesa],
    'warga' => [UserRole::Warga],
]);

it('lets only admin manage letter types and SLA', function (UserRole $role, bool $expected): void {
    $user = User::factory()->create(['role' => $role]);
    $letterType = LetterType::factory()->create();

    expect(Gate::forUser($user)->allows('create', LetterType::class))->toBe($expected)
        ->and(Gate::forUser($user)->allows('update', $letterType))->toBe($expected)
        ->and(Gate::forUser($user)->allows('delete', $letterType))->toBe($expected);
})->with([
    'admin' => [UserRole::Admin, true],
    'perangkat desa' => [UserRole::PerangkatDesa, false],
    'kepala desa' => [UserRole::KepalaDesa, false],
    'warga' => [UserRole::Warga, false],
]);
