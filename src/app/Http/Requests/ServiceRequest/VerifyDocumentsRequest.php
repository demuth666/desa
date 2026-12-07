<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Exceptions\InvalidStatusTransition;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serviceRequest = $this->route('serviceRequest');

        return $serviceRequest instanceof ServiceRequest
            && ($this->user()?->can('verifyDocuments', $serviceRequest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isRevise = $this->input('decision') === 'revise';

        return [
            'decision' => ['required', Rule::in(['approve', 'revise'])],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => $isRevise),
                Rule::when(fn (): bool => $isRevise, ['filled']),
            ],
            'advance' => ['sometimes', 'boolean'],
            'dokumen_revisi_ids' => ['nullable', 'array'],
            'dokumen_revisi_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
            'catatan.string' => 'Catatan verifikasi harus berupa teks.',
            'catatan.max' => 'Catatan verifikasi maksimal 1000 karakter.',
            'catatan.required' => InvalidStatusTransition::REVISION_NOTE_REQUIRED_MESSAGE,
            'catatan.filled' => InvalidStatusTransition::REVISION_NOTE_REQUIRED_MESSAGE,
        ];
    }
}
