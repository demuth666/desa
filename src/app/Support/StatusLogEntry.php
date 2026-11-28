<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\RequestStatusLog;

final class StatusLogEntry
{
    /**
     * @return array{id: int, status: string, status_label: string, created_at: ?string, actor: ?string, catatan: ?string}
     */
    public static function from(RequestStatusLog $log): array
    {
        return [
            'id' => $log->id,
            'status' => $log->status_ke->value,
            'status_label' => $log->status_ke->label(),
            'created_at' => $log->created_at?->toIso8601String(),
            'actor' => $log->changedBy?->name,
            'catatan' => $log->catatan,
        ];
    }
}
