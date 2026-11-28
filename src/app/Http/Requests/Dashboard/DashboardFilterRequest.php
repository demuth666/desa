<?php

declare(strict_types=1);

namespace App\Http\Requests\Dashboard;

use App\Enums\UserRole;
use App\Services\MetricsFilter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(
            UserRole::Admin,
            UserRole::PerangkatDesa,
            UserRole::KepalaDesa,
        ) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['today', 'week', 'month', 'custom'])],
            'start' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end' => [
                'nullable',
                'required_if:period,custom',
                'date_format:Y-m-d',
                'after_or_equal:start',
                'before_or_equal:today',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.in' => 'Periode dashboard yang dipilih tidak valid.',
            'start.required_if' => 'Tanggal awal periode wajib diisi.',
            'start.date_format' => 'Tanggal awal harus memakai format tahun-bulan-hari.',
            'start.before_or_equal' => 'Tanggal awal tidak boleh melewati hari ini.',
            'end.required_if' => 'Tanggal akhir periode wajib diisi.',
            'end.date_format' => 'Tanggal akhir harus memakai format tahun-bulan-hari.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'end.before_or_equal' => 'Tanggal akhir tidak boleh melewati hari ini.',
        ];
    }

    public function period(): string
    {
        return (string) ($this->validated('period') ?? 'month');
    }

    public function toMetricsFilter(): MetricsFilter
    {
        [$start, $end] = $this->range();

        return new MetricsFilter(start: $start, end: $end);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(): array
    {
        $today = CarbonImmutable::now()->startOfDay();

        return match ($this->period()) {
            'today' => [$today, $today],
            'week' => [$today->subDays(6), $today],
            'custom' => [
                CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('start'))->startOfDay(),
                CarbonImmutable::createFromFormat('Y-m-d', (string) $this->validated('end'))->startOfDay(),
            ],
            default => [$today->startOfMonth(), $today],
        };
    }
}
