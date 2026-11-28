<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Support\Nik;
use Carbon\CarbonImmutable;

/**
 * One CSV row after parsing and validation.
 *
 * Raw values are kept for the failure report so the operator can correct the
 * original file without having to guess what the importer normalised.
 */
final class ImportRow
{
    /**
     * @param  array<string, string>  $raw
     * @param  list<string>  $errors
     */
    public function __construct(
        public readonly int $line,
        public readonly array $raw,
        public readonly ?string $namaPemohon,
        public readonly ?string $nikPemohon,
        public readonly ?string $noHpPemohon,
        public readonly ?string $kodeJenisSurat,
        public readonly ?LetterType $letterType,
        public readonly ?CarbonImmutable $diterimaAt,
        public readonly ?RequestStatus $status,
        public readonly ?CarbonImmutable $diprosesAt,
        public readonly ?CarbonImmutable $selesaiAt,
        public readonly ?string $keterangan,
        public readonly ?string $catatan,
        public array $errors = [],
        public ?string $duplicateReason = null,
    ) {}

    public function isDuplicate(): bool
    {
        return $this->duplicateReason !== null;
    }

    public function isValid(): bool
    {
        return ! $this->isDuplicate() && $this->errors === [];
    }

    public function state(): ImportRowState
    {
        return match (true) {
            $this->isDuplicate() => ImportRowState::Duplicate,
            $this->errors !== [] => ImportRowState::Invalid,
            default => ImportRowState::Valid,
        };
    }

    /**
     * @return list<string>
     */
    public function failureReasons(): array
    {
        $reasons = $this->errors;

        if ($this->duplicateReason !== null) {
            $reasons[] = $this->duplicateReason;
        }

        return $reasons;
    }

    public function markDuplicate(string $reason): void
    {
        $this->duplicateReason = $reason;
    }

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    /**
     * @return array{
     *     line: int,
     *     nama_pemohon: string,
     *     nik: string,
     *     kode_jenis_surat: string,
     *     jenis_surat: ?string,
     *     diterima_at: ?string,
     *     diterima_at_raw: string,
     *     status: ?string,
     *     status_label: ?string,
     *     status_raw: string,
     *     state: string,
     *     errors: list<string>
     * }
     */
    public function toArray(): array
    {
        $nik = $this->nikPemohon ?? $this->rawValue('nik_pemohon');

        return [
            'line' => $this->line,
            'nama_pemohon' => $this->namaPemohon ?? $this->rawValue('nama_pemohon'),
            'nik' => $nik === '' ? '' : Nik::mask($nik),
            'kode_jenis_surat' => $this->kodeJenisSurat ?? $this->rawValue('kode_jenis_surat'),
            'jenis_surat' => $this->letterType?->nama,
            'diterima_at' => $this->diterimaAt?->toIso8601String(),
            'diterima_at_raw' => $this->rawValue('diterima_at'),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_raw' => $this->rawValue('status'),
            'state' => $this->state()->value,
            'errors' => $this->failureReasons(),
        ];
    }

    private function rawValue(string $key): string
    {
        return $this->raw[$key] ?? '';
    }
}
