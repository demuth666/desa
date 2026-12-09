<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Village;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class DeleteVillage
{
    /**
     * Delete a village when it has no users or service requests.
     */
    public function handle(Village $village): bool
    {
        return DB::transaction(function () use ($village): bool {
            $locked = Village::query()->lockForUpdate()->find($village->getKey());

            if ($locked === null) {
                return false;
            }

            if ($locked->users()->exists() || $locked->serviceRequests()->withTrashed()->exists()) {
                return false;
            }

            try {
                return (bool) $locked->delete();
            } catch (QueryException) {
                return false;
            }
        });
    }
}
