<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;

class DeleteUser
{
    /**
     * Delete a user only when they have no service history. Users referenced by
     * requests, status logs, or surveys must be deactivated instead.
     */
    public function handle(User $user): bool
    {
        if ($user->hasServiceHistory()) {
            return false;
        }

        $user->delete();

        return true;
    }
}
