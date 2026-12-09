<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListServiceRequestRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'jenis_surat_id' => [
                'nullable',
                'integer',
                Rule::exists(LetterType::class, 'id'),
            ],
            'sumber' => ['nullable', Rule::enum(RequestSource::class)],
            'bidang' => ['nullable', Rule::enum(VillageDivision::class)],
            'desa_id' => ['nullable', 'integer', Rule::exists(Village::class, 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.string' => 'Kata kunci pencarian harus berupa teks.',
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'status.enum' => 'Status yang dipilih tidak valid.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat yang dipilih tidak ditemukan.',
            'sumber.enum' => 'Sumber permohonan yang dipilih tidak valid.',
            'bidang.enum' => 'Bidang yang dipilih tidak valid.',
            'desa_id.integer' => 'Desa yang dipilih tidak valid.',
            'desa_id.exists' => 'Desa yang dipilih tidak ditemukan.',
        ];
    }
}
