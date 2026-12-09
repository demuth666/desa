<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Village;

class VillagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Village $village): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, Village $village): bool
    {
        return $user->role === UserRole::Admin;
    }
}
