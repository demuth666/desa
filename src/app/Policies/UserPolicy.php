<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->hasAnyRole(UserRole::Admin) && ! $user->is($target);
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->hasAnyRole(UserRole::Admin) && ! $user->is($target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasAnyRole(UserRole::Admin) && ! $user->is($target);
    }
}
