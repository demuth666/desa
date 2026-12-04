<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Support\RequestDocuments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOwnServiceRequestRequest extends FormRequest
{
    private ?LetterType $resolvedLetterType = null;

    private bool $letterTypeLoaded = false;

    public function authorize(): bool
    {
        return $this->user()?->can('create', ServiceRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $documentValidation = RequestDocuments::validationRules($this->selectedLetterType(), true);

        return array_merge([
            'jenis_surat_id' => [
                'required',
                'integer',
                Rule::exists(LetterType::class, 'id')->where('is_active', true),
            ],
            'keterangan' => ['required', 'string', 'max:1000'],
        ], $documentValidation['rules']);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $documentValidation = RequestDocuments::validationRules($this->selectedLetterType(), true);

        return array_merge([
            'jenis_surat_id.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat tidak tersedia. Pilih jenis surat lain.',
            'keterangan.required' => 'Keperluan permohonan wajib diisi.',
            'keterangan.string' => 'Keperluan permohonan harus berupa teks.',
            'keterangan.max' => 'Keperluan permohonan maksimal 1000 karakter.',
        ], $documentValidation['messages']);
    }

    private function selectedLetterType(): ?LetterType
    {
        if ($this->letterTypeLoaded) {
            return $this->resolvedLetterType;
        }

        $this->letterTypeLoaded = true;
        $letterTypeId = $this->input('jenis_surat_id');

        if (! is_numeric($letterTypeId)) {
            return null;
        }

        return $this->resolvedLetterType = LetterType::query()
            ->where('is_active', true)
            ->find((int) $letterTypeId);
    }
}
