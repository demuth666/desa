<?php

declare(strict_types=1);

namespace App\Services\Import;

enum ImportRowState: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Duplicate = 'duplicate';
}
