<?php

declare(strict_types=1);

namespace App\Http\Requests\Import;

use App\Models\ServiceRequest;
use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfirmImportRequest extends FormRequest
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
            'desa_id' => ['nullable', 'integer', Rule::exists(Village::class, 'id')],
        ];
    }
}
