<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use App\Enums\VillageDivision;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class UserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }

        if (is_string($this->input('nik'))) {
            $this->merge(['nik' => trim($this->input('nik'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function profileRules(): array
    {
        $user = $this->target();

        $emailUnique = Rule::unique(User::class, 'email');
        $nikUnique = Rule::unique(User::class, 'nik');

        if ($user !== null) {
            $emailUnique->ignore($user);
            $nikUnique->ignore($user);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                $emailUnique,
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
            'bidang' => ['nullable', Rule::enum(VillageDivision::class)],
            'desa_id' => [
                Rule::requiredIf(fn (): bool => $this->input('role') !== UserRole::Admin->value && Village::query()->exists()),
                'nullable',
                'integer',
                Rule::exists(Village::class, 'id'),
            ],
            'nik' => [
                Rule::requiredIf(fn (): bool => $this->nikIsRequired()),
                'nullable',
                'string',
                'digits:16',
                $nikUnique,
            ],
            'no_hp' => [
                Rule::requiredIf(fn (): bool => $this->input('role') === UserRole::Warga->value),
                'nullable',
                'string',
                'max:20',
            ],
            'alamat' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.string' => 'Alamat email harus berupa teks.',
            'email.lowercase' => 'Alamat email harus menggunakan huruf kecil.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.enum' => 'Peran pengguna tidak valid.',
            'bidang.enum' => 'Bidang yang dipilih tidak valid.',
            'desa_id.required' => 'Desa wajib dipilih untuk peran selain Admin.',
            'desa_id.integer' => 'Desa yang dipilih tidak valid.',
            'desa_id.exists' => 'Desa yang dipilih tidak ditemukan.',
            'nik.required' => 'NIK wajib diisi untuk akun warga.',
            'nik.string' => 'NIK harus berupa teks.',
            'nik.digits' => 'NIK harus terdiri dari 16 digit.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'no_hp.required' => 'Nomor HP wajib diisi untuk akun warga.',
            'no_hp.string' => 'Nomor HP harus berupa teks.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'alamat.string' => 'Alamat harus berupa teks.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }

    protected function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    private function nikIsRequired(): bool
    {
        if ($this->input('role') !== UserRole::Warga->value) {
            return false;
        }

        $target = $this->target();

        return $target === null || blank($target->nik);
    }
}
