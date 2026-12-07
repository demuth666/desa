<?php

declare(strict_types=1);

use App\Enums\RequestSource;
use App\Enums\RequestStatus;

it('labels every request status in Indonesian', function (RequestStatus $status, string $label): void {
    expect($status->label())->toBe($label);
})->with([
    'diterima' => [RequestStatus::Diterima, 'Diterima'],
    'diproses' => [RequestStatus::Diproses, 'Diproses'],
    'perlu_revisi' => [RequestStatus::PerluRevisi, 'Perlu Revisi'],
    'selesai' => [RequestStatus::Selesai, 'Selesai'],
    'ditolak' => [RequestStatus::Ditolak, 'Ditolak'],
    'dibatalkan' => [RequestStatus::Dibatalkan, 'Dibatalkan'],
]);

it('marks completed, rejected, and cancelled requests as final', function (RequestStatus $status, bool $isFinal): void {
    expect($status->isFinal())->toBe($isFinal);
})->with([
    'diterima' => [RequestStatus::Diterima, false],
    'diproses' => [RequestStatus::Diproses, false],
    'perlu_revisi' => [RequestStatus::PerluRevisi, false],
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

it('defines the status transitions allowed by the business rules', function (RequestStatus $status, array $allowed): void {
    expect(array_map(static fn (RequestStatus $item): string => $item->value, $status->allowedTransitions()))->toBe($allowed);
})->with([
    'diterima' => [RequestStatus::Diterima, ['diproses', 'perlu_revisi', 'ditolak', 'dibatalkan']],
    'diproses' => [RequestStatus::Diproses, ['selesai', 'perlu_revisi', 'ditolak']],
    'perlu_revisi' => [RequestStatus::PerluRevisi, ['diterima', 'diproses', 'ditolak', 'dibatalkan']],
    'selesai' => [RequestStatus::Selesai, []],
    'ditolak' => [RequestStatus::Ditolak, []],
    'dibatalkan' => [RequestStatus::Dibatalkan, []],
]);

it('checks whether a transition is allowed', function (): void {
    expect(RequestStatus::Diterima->canTransitionTo(RequestStatus::Diproses))->toBeTrue()
        ->and(RequestStatus::Diterima->canTransitionTo(RequestStatus::PerluRevisi))->toBeTrue()
        ->and(RequestStatus::Diterima->canTransitionTo(RequestStatus::Ditolak))->toBeTrue()
        ->and(RequestStatus::Diterima->canTransitionTo(RequestStatus::Dibatalkan))->toBeTrue()
        ->and(RequestStatus::Diterima->canTransitionTo(RequestStatus::Selesai))->toBeFalse()
        ->and(RequestStatus::Diproses->canTransitionTo(RequestStatus::Selesai))->toBeTrue()
        ->and(RequestStatus::Diproses->canTransitionTo(RequestStatus::PerluRevisi))->toBeTrue()
        ->and(RequestStatus::Diproses->canTransitionTo(RequestStatus::Dibatalkan))->toBeFalse()
        ->and(RequestStatus::PerluRevisi->canTransitionTo(RequestStatus::Diterima))->toBeTrue()
        ->and(RequestStatus::Selesai->canTransitionTo(RequestStatus::Ditolak))->toBeFalse();
});
