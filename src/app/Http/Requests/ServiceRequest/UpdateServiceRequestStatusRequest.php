<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Enums\RequestStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serviceRequest = $this->route('serviceRequest');

        return $serviceRequest instanceof ServiceRequest
            && ($this->user()?->can('updateStatus', $serviceRequest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $requiresNote = in_array(
            $this->input('status'),
            [RequestStatus::Ditolak->value, RequestStatus::PerluRevisi->value],
            true,
        );

        return [
            'status' => ['required', Rule::enum(RequestStatus::class)],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => $requiresNote),
                Rule::when(fn (): bool => $requiresNote, ['filled']),
            ],
            'dokumen_revisi_ids' => ['nullable', 'array'],
            'dokumen_revisi_ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $isRevision = $this->input('status') === RequestStatus::PerluRevisi->value;
        $requiredMessage = $isRevision
            ? InvalidStatusTransition::REVISION_NOTE_REQUIRED_MESSAGE
            : InvalidStatusTransition::NOTE_REQUIRED_MESSAGE;

        return [
            'status.required' => 'Status baru wajib dipilih.',
            'status.enum' => 'Status yang dipilih tidak valid.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'catatan.required' => $requiredMessage,
            'catatan.filled' => $requiredMessage,
        ];
    }
}
