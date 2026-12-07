<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;
use App\Support\RequestDocuments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResubmitServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serviceRequest = $this->route('serviceRequest');

        return $serviceRequest instanceof ServiceRequest
            && ($this->user()?->can('resubmit', $serviceRequest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pesan' => ['nullable', 'string', 'max:1000'],
            'dokumen_revisi' => ['nullable', 'array'],
            'dokumen_revisi.*' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:'.RequestDocuments::MAX_FILE_SIZE_KB,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pesan.string' => 'Pesan revisi harus berupa teks.',
            'pesan.max' => 'Pesan revisi maksimal 1000 karakter.',
            'dokumen_revisi.array' => 'Daftar berkas revisi tidak valid.',
            'dokumen_revisi.*.file' => 'Berkas revisi tidak valid.',
            'dokumen_revisi.*.mimes' => 'Berkas revisi harus berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen_revisi.*.max' => 'Ukuran berkas revisi maksimal 2 MB.',
        ];
    }
}
