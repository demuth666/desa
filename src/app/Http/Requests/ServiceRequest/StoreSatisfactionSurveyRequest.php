<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSatisfactionSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serviceRequest = $this->route('serviceRequest');

        return $serviceRequest instanceof ServiceRequest
            && ($this->user()?->can('submitSurvey', $serviceRequest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating_kecepatan' => ['required', 'integer', 'between:1,5'],
            'rating_keramahan' => ['required', 'integer', 'between:1,5'],
            'rating_kejelasan' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating_kecepatan.required' => 'Nilai kecepatan pelayanan wajib dipilih.',
            'rating_kecepatan.integer' => 'Nilai kecepatan pelayanan harus berupa angka.',
            'rating_kecepatan.between' => 'Nilai kecepatan pelayanan harus antara 1 sampai 5.',
            'rating_keramahan.required' => 'Nilai keramahan petugas wajib dipilih.',
            'rating_keramahan.integer' => 'Nilai keramahan petugas harus berupa angka.',
            'rating_keramahan.between' => 'Nilai keramahan petugas harus antara 1 sampai 5.',
            'rating_kejelasan.required' => 'Nilai kejelasan informasi wajib dipilih.',
            'rating_kejelasan.integer' => 'Nilai kejelasan informasi harus berupa angka.',
            'rating_kejelasan.between' => 'Nilai kejelasan informasi harus antara 1 sampai 5.',
            'komentar.string' => 'Komentar harus berupa teks.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
        ];
    }
}
