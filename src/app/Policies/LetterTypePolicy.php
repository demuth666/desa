<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\User;

class LetterTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LetterType $letterType): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }

    public function update(User $user, LetterType $letterType): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }

    public function delete(User $user, LetterType $letterType): bool
    {
        return $user->hasAnyRole(UserRole::Admin);
    }
}
