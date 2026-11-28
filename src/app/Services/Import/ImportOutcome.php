<?php

declare(strict_types=1);

namespace App\Services\Import;

final readonly class ImportOutcome
{
    /**
     * @param  list<ImportRow>  $failures
     */
    public function __construct(
        public int $imported,
        public int $skipped,
        public int $failed,
        public array $failures,
    ) {}
}
