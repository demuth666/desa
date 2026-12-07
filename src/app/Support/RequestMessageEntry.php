<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\UserRole;
use App\Models\RequestMessage;

final class RequestMessageEntry
{
    /**
     * @return array{
     *     id: int,
     *     pesan: string,
     *     tipe: string,
     *     tipe_label: string,
     *     sender_name: string,
     *     sender_role: string,
     *     is_staff: bool,
     *     created_at: ?string
     * }
     */
    public static function from(RequestMessage $message): array
    {
        $sender = $message->sender;
        $role = $sender?->role;

        return [
            'id' => $message->id,
            'pesan' => $message->pesan,
            'tipe' => $message->tipe->value,
            'tipe_label' => $message->tipe->label(),
            'sender_name' => $sender?->name ?? 'Sistem',
            'sender_role' => $role?->label() ?? 'Sistem',
            'is_staff' => $role !== null && $role !== UserRole::Warga,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
