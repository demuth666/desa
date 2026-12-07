<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\RequestStatus;
use RuntimeException;

final class InvalidStatusTransition extends RuntimeException
{
    public const NOTE_REQUIRED_MESSAGE = 'Catatan alasan wajib diisi saat menolak permohonan.';

    public const REVISION_NOTE_REQUIRED_MESSAGE = 'Catatan revisi wajib diisi agar pemohon tahu apa yang perlu diperbaiki.';

    public static function between(RequestStatus $from, RequestStatus $to): self
    {
        return new self("Status {$from->label()} tidak dapat diubah menjadi {$to->label()}.");
    }

    public static function noteRequired(): self
    {
        return new self(self::NOTE_REQUIRED_MESSAGE);
    }

    public static function revisionNoteRequired(): self
    {
        return new self(self::REVISION_NOTE_REQUIRED_MESSAGE);
    }
}
