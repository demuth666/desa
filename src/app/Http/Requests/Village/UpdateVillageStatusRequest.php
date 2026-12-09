<?php

declare(strict_types=1);

namespace App\Http\Requests\Village;

use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVillageStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $village = $this->route('village');

        return $village instanceof Village && ($this->user()?->can('update', $village) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_active.required' => 'Status aktif desa wajib dipilih.',
            'is_active.boolean' => 'Status aktif desa tidak valid.',
        ];
    }
}
