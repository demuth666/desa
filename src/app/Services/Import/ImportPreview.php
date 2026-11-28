<?php

declare(strict_types=1);

namespace App\Services\Import;

final class ImportPreview
{
    /**
     * @param  list<ImportRow>  $rows
     * @param  list<string>  $fileErrors
     */
    public function __construct(
        public readonly array $rows,
        public readonly array $fileErrors = [],
        public readonly ?string $fileName = null,
    ) {}

    public function hasFileErrors(): bool
    {
        return $this->fileErrors !== [];
    }

    public function total(): int
    {
        return count($this->rows);
    }

    /**
     * @return list<ImportRow>
     */
    public function validRows(): array
    {
        return array_values(array_filter($this->rows, static fn (ImportRow $row): bool => $row->isValid()));
    }

    /**
     * @return list<ImportRow>
     */
    public function invalidRows(): array
    {
        return array_values(array_filter($this->rows, static fn (ImportRow $row): bool => $row->state() === ImportRowState::Invalid));
    }

    /**
     * @return list<ImportRow>
     */
    public function duplicateRows(): array
    {
        return array_values(array_filter($this->rows, static fn (ImportRow $row): bool => $row->isDuplicate()));
    }

    public function toArray(): array
    {
        return [
            'file_name' => $this->fileName,
            'total' => $this->total(),
            'valid' => count($this->validRows()),
            'invalid' => count($this->invalidRows()),
            'duplicate' => count($this->duplicateRows()),
            'rows' => array_map(static fn (ImportRow $row): array => $row->toArray(), $this->rows),
        ];
    }
}
