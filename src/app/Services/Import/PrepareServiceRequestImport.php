<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Collection;

/**
 * Read an uploaded CSV and validate every row without writing anything.
 *
 * The importer is intentionally forgiving about the file's shape (column
 * order, optional columns, comma or semicolon separators) but strict about
 * the business rules: valid letter type codes, chronological timestamps,
 * status-specific requirements, and duplicates by NIK + letter type + time.
 */
final class PrepareServiceRequestImport
{
    public const MAX_ROWS = 2000;

    public function handle(string $path, ?string $fileName = null): ImportPreview
    {
        $parsed = $this->readRows($path);

        if ($parsed['errors'] !== []) {
            return new ImportPreview([], $parsed['errors'], $fileName);
        }

        /** @var Collection<string, LetterType> $letterTypes */
        $letterTypes = LetterType::query()
            ->get()
            ->keyBy(static fn (LetterType $letterType): string => mb_strtoupper($letterType->kode));

        $existingKeys = $this->existingDuplicateKeys($parsed['rows']);
        $seenKeys = [];
        $rows = [];

        foreach ($parsed['rows'] as $rawRow) {
            $row = $this->validateRow($rawRow['line'], $rawRow['values'], $letterTypes);

            if ($row->isValid() && $row->letterType !== null && $row->nikPemohon !== null && $row->diterimaAt !== null) {
                $key = $this->duplicateKey($row->nikPemohon, $row->letterType, $row->diterimaAt);

                if (isset($existingKeys[$key])) {
                    $row->markDuplicate('Sudah ada permohonan dengan NIK, jenis surat, dan waktu diterima yang sama.');
                } elseif (isset($seenKeys[$key])) {
                    $row->markDuplicate('Baris ini sama dengan baris sebelumnya (NIK, jenis surat, dan waktu diterima).');
                } else {
                    $seenKeys[$key] = true;
                }
            }

            $rows[] = $row;
        }

        return new ImportPreview($rows, [], $fileName);
    }

    /**
     * @return array{rows: list<array{line: int, values: array<string, string>}>, errors: list<string>}
     */
    private function readRows(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return ['rows' => [], 'errors' => ['Berkas tidak dapat dibaca.']];
        }

        try {
            $firstLine = fgets($handle);
            rewind($handle);

            $delimiter = $firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')
                ? ';'
                : ',';

            $header = fgetcsv($handle, 0, $delimiter, '"', '');

            if ($header === false) {
                return ['rows' => [], 'errors' => ['Berkas CSV kosong.']];
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
            $headers = array_map(static fn (mixed $value): string => mb_strtolower(trim((string) $value)), $header);

            if (array_filter($headers, static fn (string $value): bool => $value !== '') === []) {
                return ['rows' => [], 'errors' => ['Berkas CSV kosong.']];
            }

            $namedHeaders = array_values(array_filter($headers, static fn (string $value): bool => $value !== ''));

            if (count($namedHeaders) !== count(array_unique($namedHeaders))) {
                return ['rows' => [], 'errors' => ['Header CSV memuat nama kolom ganda.']];
            }

            $missingColumns = array_values(array_diff(ServiceRequestImportColumns::REQUIRED, $headers));

            if ($missingColumns !== []) {
                return ['rows' => [], 'errors' => ['Kolom wajib tidak ditemukan: '.implode(', ', $missingColumns).'.']];
            }

            $rows = [];
            $line = 1;

            while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $line++;

                if ($this->isEmptyRow($cells)) {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    return [
                        'rows' => [],
                        'errors' => ['Berkas maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris data per impor.'],
                    ];
                }

                $values = [];

                foreach ($headers as $index => $name) {
                    if ($name === '') {
                        continue;
                    }

                    $values[$name] = trim((string) ($cells[$index] ?? ''));
                }

                $rows[] = ['line' => $line, 'values' => $values];
            }

            if ($rows === []) {
                return ['rows' => [], 'errors' => ['Berkas tidak berisi baris data.']];
            }

            return ['rows' => $rows, 'errors' => []];
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, string>  $values
     * @param  Collection<string, LetterType>  $letterTypes
     */
    private function validateRow(int $line, array $values, Collection $letterTypes): ImportRow
    {
        $errors = [];
        $now = CarbonImmutable::now();

        $namaPemohon = $this->stringValue($values, 'nama_pemohon');

        if ($namaPemohon === null) {
            $errors[] = 'Nama pemohon wajib diisi.';
        } elseif (mb_strlen($namaPemohon) > 255) {
            $errors[] = 'Nama pemohon maksimal 255 karakter.';
        }

        $nikPemohon = $this->stringValue($values, 'nik_pemohon');

        if ($nikPemohon === null) {
            $errors[] = 'NIK wajib diisi.';
        } elseif (preg_match('/^\d{16}$/', $nikPemohon) !== 1) {
            $errors[] = 'NIK harus terdiri dari 16 digit angka.';
        }

        $noHpPemohon = $this->stringValue($values, 'no_hp');

        if ($noHpPemohon !== null && mb_strlen($noHpPemohon) > 20) {
            $errors[] = 'Nomor HP maksimal 20 karakter.';
        }

        $kodeJenisSurat = $this->stringValue($values, 'kode_jenis_surat');
        $normalizedKode = $kodeJenisSurat !== null ? mb_strtoupper($kodeJenisSurat) : null;
        $letterType = $normalizedKode !== null ? $letterTypes->get($normalizedKode) : null;

        if ($kodeJenisSurat === null) {
            $errors[] = 'Kode jenis surat wajib diisi.';
        } elseif ($letterType === null) {
            $errors[] = 'Kode jenis surat "'.$normalizedKode.'" tidak dikenal.';
        }

        $diterimaRaw = $this->stringValue($values, 'diterima_at');
        $diterimaAt = null;

        if ($diterimaRaw === null) {
            $errors[] = 'Waktu diterima wajib diisi.';
        } else {
            $diterimaAt = $this->parseDate($diterimaRaw);

            if ($diterimaAt === null) {
                $errors[] = 'Waktu diterima tidak valid. Gunakan format YYYY-MM-DD HH:MM:SS.';
            } elseif ($diterimaAt->greaterThan($now)) {
                $errors[] = 'Waktu diterima tidak boleh di masa depan.';
            }
        }

        $statusRaw = $this->stringValue($values, 'status');
        $status = null;

        if ($statusRaw === null) {
            $errors[] = 'Status wajib diisi.';
        } else {
            $status = RequestStatus::tryFrom(mb_strtolower($statusRaw));

            if ($status === null || $status === RequestStatus::PerluRevisi) {
                $status = null;
                $errors[] = 'Status "'.$statusRaw.'" tidak dikenal. Gunakan salah satu: '.$this->statusList().'.';
            }
        }

        $diprosesRaw = $this->stringValue($values, 'diproses_at');
        $diprosesAt = null;

        if ($diprosesRaw !== null) {
            $diprosesAt = $this->parseDate($diprosesRaw);

            if ($diprosesAt === null) {
                $errors[] = 'Waktu diproses tidak valid. Gunakan format YYYY-MM-DD HH:MM:SS.';
            } elseif ($diprosesAt->greaterThan($now)) {
                $errors[] = 'Waktu diproses tidak boleh di masa depan.';
            }
        }

        $selesaiRaw = $this->stringValue($values, 'selesai_at');
        $selesaiAt = null;

        if ($selesaiRaw !== null) {
            $selesaiAt = $this->parseDate($selesaiRaw);

            if ($selesaiAt === null) {
                $errors[] = 'Waktu selesai tidak valid. Gunakan format YYYY-MM-DD HH:MM:SS.';
            } elseif ($selesaiAt->greaterThan($now)) {
                $errors[] = 'Waktu selesai tidak boleh di masa depan.';
            }
        }

        $keterangan = $this->stringValue($values, 'keterangan');

        if ($keterangan !== null && mb_strlen($keterangan) > 1000) {
            $errors[] = 'Keterangan maksimal 1000 karakter.';
        }

        $catatan = $this->stringValue($values, 'catatan');

        if ($catatan !== null && mb_strlen($catatan) > 1000) {
            $errors[] = 'Catatan maksimal 1000 karakter.';
        }

        $errors = [
            ...$errors,
            ...$this->statusErrors($status, $diterimaAt, $diprosesAt, $selesaiAt, $catatan, $diprosesRaw, $selesaiRaw),
        ];

        return new ImportRow(
            line: $line,
            raw: $values,
            namaPemohon: $namaPemohon,
            nikPemohon: $nikPemohon,
            noHpPemohon: $noHpPemohon,
            kodeJenisSurat: $normalizedKode,
            letterType: $letterType,
            diterimaAt: $diterimaAt,
            status: $status,
            diprosesAt: $diprosesAt,
            selesaiAt: $selesaiAt,
            keterangan: $keterangan,
            catatan: $catatan,
            errors: $errors,
        );
    }

    /**
     * @return list<string>
     */
    private function statusErrors(
        ?RequestStatus $status,
        ?CarbonImmutable $diterimaAt,
        ?CarbonImmutable $diprosesAt,
        ?CarbonImmutable $selesaiAt,
        ?string $catatan,
        ?string $diprosesRaw,
        ?string $selesaiRaw,
    ): array {
        if ($status === null) {
            return [];
        }

        $errors = [];

        if ($status === RequestStatus::Diterima) {
            if ($diprosesAt !== null) {
                $errors[] = 'Status diterima tidak boleh memiliki waktu diproses.';
            }

            if ($selesaiAt !== null) {
                $errors[] = 'Status diterima tidak boleh memiliki waktu selesai.';
            }

            return $errors;
        }

        if ($status === RequestStatus::Diproses) {
            if ($diprosesRaw === null) {
                $errors[] = 'Waktu diproses wajib diisi untuk status diproses.';
            }

            if ($diterimaAt !== null && $diprosesAt !== null && $diprosesAt->lessThan($diterimaAt)) {
                $errors[] = 'Waktu diproses tidak boleh sebelum waktu diterima.';
            }

            if ($selesaiAt !== null) {
                $errors[] = 'Status diproses tidak boleh memiliki waktu selesai.';
            }

            return $errors;
        }

        if ($status === RequestStatus::Selesai) {
            if ($selesaiRaw === null) {
                $errors[] = 'Waktu selesai wajib diisi untuk status selesai.';
            }

            if ($diterimaAt !== null && $selesaiAt !== null && $selesaiAt->lessThan($diterimaAt)) {
                $errors[] = 'Waktu selesai tidak boleh sebelum waktu diterima.';
            }

            if ($diterimaAt !== null && $diprosesAt !== null && $diprosesAt->lessThan($diterimaAt)) {
                $errors[] = 'Waktu diproses tidak boleh sebelum waktu diterima.';
            }

            if ($diprosesAt !== null && $selesaiAt !== null && $diprosesAt->greaterThan($selesaiAt)) {
                $errors[] = 'Waktu diproses tidak boleh setelah waktu selesai.';
            }

            return $errors;
        }

        if ($status === RequestStatus::Ditolak) {
            if ($catatan === null) {
                $errors[] = 'Catatan wajib diisi untuk status ditolak.';
            }

            if ($diterimaAt !== null && $diprosesAt !== null && $diprosesAt->lessThan($diterimaAt)) {
                $errors[] = 'Waktu diproses tidak boleh sebelum waktu diterima.';
            }

            if ($selesaiAt !== null) {
                $errors[] = 'Status ditolak tidak boleh memiliki waktu selesai.';
            }

            return $errors;
        }

        if ($diprosesAt !== null) {
            $errors[] = 'Status dibatalkan tidak boleh memiliki waktu diproses.';
        }

        if ($selesaiAt !== null) {
            $errors[] = 'Status dibatalkan tidak boleh memiliki waktu selesai.';
        }

        return $errors;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function stringValue(array $values, string $key): ?string
    {
        $value = trim((string) ($values[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        $timezone = (string) config('app.timezone');

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value, $timezone);
            } catch (InvalidFormatException) {
                continue;
            }

            if ($date !== false && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }

    private function statusList(): string
    {
        return implode(', ', array_map(
            static fn (RequestStatus $status): string => $status->value,
            [
                RequestStatus::Diterima,
                RequestStatus::Diproses,
                RequestStatus::Selesai,
                RequestStatus::Ditolak,
                RequestStatus::Dibatalkan,
            ],
        ));
    }

    /**
     * @param  list<array{line: int, values: array<string, string>}>  $rows
     * @return array<string, true>
     */
    private function existingDuplicateKeys(array $rows): array
    {
        $niks = [];

        foreach ($rows as $row) {
            $nik = trim($row['values']['nik_pemohon'] ?? '');

            if (preg_match('/^\d{16}$/', $nik) === 1) {
                $niks[$nik] = true;
            }
        }

        if ($niks === []) {
            return [];
        }

        $keys = [];

        ServiceRequest::query()
            ->withTrashed()
            ->whereIn('nik_pemohon', array_keys($niks))
            ->get(['nik_pemohon', 'jenis_surat_id', 'diterima_at'])
            ->each(function (ServiceRequest $serviceRequest) use (&$keys): void {
                $key = $serviceRequest->nik_pemohon
                    .'|'.$serviceRequest->jenis_surat_id
                    .'|'.$serviceRequest->diterima_at->format('Y-m-d H:i:s');

                $keys[$key] = true;
            });

        return $keys;
    }

    private function duplicateKey(string $nik, LetterType $letterType, CarbonImmutable $diterimaAt): string
    {
        return $nik.'|'.$letterType->getKey().'|'.$diterimaAt->format('Y-m-d H:i:s');
    }
}
