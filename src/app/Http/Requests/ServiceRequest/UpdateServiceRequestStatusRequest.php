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
        return [
            'status' => ['required', Rule::enum(RequestStatus::class)],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => $this->input('status') === RequestStatus::Ditolak->value),
                Rule::when(
                    fn (): bool => $this->input('status') === RequestStatus::Ditolak->value,
                    ['filled'],
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status baru wajib dipilih.',
            'status.enum' => 'Status yang dipilih tidak valid.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'catatan.required' => InvalidStatusTransition::NOTE_REQUIRED_MESSAGE,
            'catatan.filled' => InvalidStatusTransition::NOTE_REQUIRED_MESSAGE,
        ];
    }
}
