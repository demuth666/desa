<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Models\LetterType;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOwnServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ServiceRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_surat_id' => [
                'required',
                'integer',
                Rule::exists(LetterType::class, 'id')->where('is_active', true),
            ],
            'keterangan' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_surat_id.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat tidak tersedia. Pilih jenis surat lain.',
            'keterangan.required' => 'Keperluan permohonan wajib diisi.',
            'keterangan.string' => 'Keperluan permohonan harus berupa teks.',
            'keterangan.max' => 'Keperluan permohonan maksimal 1000 karakter.',
        ];
    }
}
