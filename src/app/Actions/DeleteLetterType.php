<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\LetterType;

class DeleteLetterType
{
    /**
     * Delete an unused letter type. Letter types referenced by any request,
     * including soft-deleted ones, must be deactivated instead.
     */
    public function handle(LetterType $letterType): bool
    {
        if ($letterType->serviceRequests()->withTrashed()->exists()) {
            return false;
        }

        $letterType->delete();

        return true;
    }
}
