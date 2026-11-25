<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel;

it('uses the Jakarta timezone and Indonesian locale', function (): void {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.faker_locale'))->toBe('id_ID');
});

it('connects to the PostgreSQL database', function (): void {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and(DB::connection()->getPdo())->not->toBeNull();
});

it('renders the login page', function (): void {
    $this->get('/login')->assertOk();
});

it('has the Excel package available', function (): void {
    expect(class_exists(Excel::class))->toBeTrue();
});
