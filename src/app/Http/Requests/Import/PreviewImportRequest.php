<?php

declare(strict_types=1);

namespace App\Http\Requests\Import;

use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PreviewImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('createManual', ServiceRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas CSV yang akan diimpor.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.uploaded' => 'Berkas gagal diunggah. Coba lagi.',
            'file.extensions' => 'Berkas harus berekstensi .csv.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ];
    }
}
