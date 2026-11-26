<?php

declare(strict_types=1);

namespace App\Http\Requests\LetterType;

use App\Models\LetterType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLetterTypeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $letterType = $this->route('letterType');

        return $letterType instanceof LetterType
            && ($this->user()?->can('update', $letterType) ?? false);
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
            'is_active.required' => 'Status aktif wajib diisi.',
            'is_active.boolean' => 'Status aktif tidak valid.',
        ];
    }
}
