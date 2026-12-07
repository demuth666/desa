<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\EducationLevel;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\ProfileDocuments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('nik') && is_string($this->input('nik'))) {
            $trimmed = trim($this->input('nik'));
            $this->merge(['nik' => $trimmed === '' ? null : $trimmed]);
        }

        foreach (['no_hp', 'alamat', 'npwp', 'pendidikan_terakhir'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isWarga = $user?->role === UserRole::Warga;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user?->id),
            ],
            'nik' => [
                'sometimes',
                Rule::requiredIf(fn (): bool => $isWarga),
                'nullable',
                'string',
                'digits:16',
                Rule::unique(User::class, 'nik')->ignore($user?->id),
            ],
            'no_hp' => [
                'sometimes',
                Rule::requiredIf(fn (): bool => $isWarga),
                'nullable',
                'string',
                'max:20',
            ],
            'alamat' => ['sometimes', 'nullable', 'string', 'max:255'],
            'npwp' => ['sometimes', 'nullable', 'string', 'max:30'],
            'pendidikan_terakhir' => ['sometimes', 'nullable', Rule::enum(EducationLevel::class)],
        ];

        foreach (ProfileDocuments::types() as $key => $meta) {
            $rules[$key] = [
                'sometimes',
                'nullable',
                'file',
                'mimes:'.$meta['mimes'],
                'max:'.ProfileDocuments::MAX_FILE_SIZE_KB,
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'nik.required' => 'NIK wajib diisi untuk akun warga.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
            'nik.unique' => 'NIK sudah terdaftar pada akun lain.',
            'no_hp.required' => 'Nomor HP wajib diisi untuk akun warga.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'npwp.max' => 'Nomor NPWP maksimal 30 karakter.',
            'pendidikan_terakhir.enum' => 'Pilihan pendidikan terakhir tidak valid.',
        ];

        foreach (ProfileDocuments::types() as $key => $meta) {
            $messages[$key.'.file'] = 'Berkas '.$meta['label'].' tidak valid.';
            $messages[$key.'.mimes'] = 'Format '.$meta['label'].' harus sesuai ketentuan ('.$meta['mimes'].').';
            $messages[$key.'.max'] = 'Ukuran '.$meta['label'].' maksimal 2 MB.';
        }

        return $messages;
    }
}
