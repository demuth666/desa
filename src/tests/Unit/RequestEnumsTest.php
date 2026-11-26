<?php

declare(strict_types=1);

use App\Enums\RequestSource;
use App\Enums\RequestStatus;

it('labels every request status in Indonesian', function (RequestStatus $status, string $label): void {
    expect($status->label())->toBe($label);
})->with([
    'diterima' => [RequestStatus::Diterima, 'Diterima'],
    'diproses' => [RequestStatus::Diproses, 'Diproses'],
    'selesai' => [RequestStatus::Selesai, 'Selesai'],
    'ditolak' => [RequestStatus::Ditolak, 'Ditolak'],
    'dibatalkan' => [RequestStatus::Dibatalkan, 'Dibatalkan'],
]);

it('marks completed, rejected, and cancelled requests as final', function (RequestStatus $status, bool $isFinal): void {
    expect($status->isFinal())->toBe($isFinal);
})->with([
    'diterima' => [RequestStatus::Diterima, false],
    'diproses' => [RequestStatus::Diproses, false],
    'selesai' => [RequestStatus::Selesai, true],
    'ditolak' => [RequestStatus::Ditolak, true],
    'dibatalkan' => [RequestStatus::Dibatalkan, true],
]);

it('labels every request source in Indonesian', function (RequestSource $source, string $label): void {
    expect($source->label())->toBe($label);
})->with([
    'warga' => [RequestSource::Warga, 'Warga'],
    'manual' => [RequestSource::Manual, 'Manual'],
    'import' => [RequestSource::Import, 'Impor'],
]);
