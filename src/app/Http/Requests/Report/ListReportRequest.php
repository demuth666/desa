<?php

declare(strict_types=1);

namespace App\Http\Requests\Report;

use App\Enums\LatenessFilter;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', ServiceRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'periode' => ['nullable', Rule::in(['today', 'week', 'month', 'custom'])],
            'start' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,custom'],
            'end' => ['nullable', 'date_format:Y-m-d', 'required_if:periode,custom', 'after_or_equal:start'],
            'q' => ['nullable', 'string', 'max:100'],
            'jenis_surat_id' => [
                'nullable',
                'integer',
                Rule::exists(LetterType::class, 'id'),
            ],
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'petugas_id' => [
                'nullable',
                'integer',
                Rule::exists(User::class, 'id')->whereIn('role', [
                    UserRole::Admin->value,
                    UserRole::PerangkatDesa->value,
                ]),
            ],
            'keterlambatan' => ['nullable', Rule::enum(LatenessFilter::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.in' => 'Periode yang dipilih tidak valid.',
            'start.date_format' => 'Tanggal awal harus memakai format tahun-bulan-tanggal.',
            'start.required_if' => 'Tanggal awal wajib diisi untuk rentang kustom.',
            'end.date_format' => 'Tanggal akhir harus memakai format tahun-bulan-tanggal.',
            'end.required_if' => 'Tanggal akhir wajib diisi untuk rentang kustom.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'q.string' => 'Kata kunci pencarian harus berupa teks.',
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat yang dipilih tidak ditemukan.',
            'status.enum' => 'Status yang dipilih tidak valid.',
            'petugas_id.integer' => 'Petugas yang dipilih tidak valid.',
            'petugas_id.exists' => 'Petugas yang dipilih tidak ditemukan.',
            'keterlambatan.enum' => 'Filter keterlambatan yang dipilih tidak valid.',
        ];
    }
}
