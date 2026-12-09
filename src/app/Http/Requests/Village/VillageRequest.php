<?php

declare(strict_types=1);

namespace App\Http\Requests\Village;

use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class VillageRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode'))) {
            $this->merge(['kode' => Str::upper(trim($this->input('kode')))]);
        }

        if (is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }

        if (is_string($this->input('kecamatan'))) {
            $trimmed = trim($this->input('kecamatan'));
            $this->merge(['kecamatan' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function villageRules(): array
    {
        $village = $this->target();
        $uniqueKode = Rule::unique(Village::class, 'kode');

        if ($village !== null) {
            $uniqueKode->ignore($village);
        }

        return [
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', $uniqueKode],
            'nama' => ['required', 'string', 'max:120'],
            'kecamatan' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode desa wajib diisi.',
            'kode.max' => 'Kode desa maksimal 30 karakter.',
            'kode.regex' => 'Kode desa hanya boleh berisi huruf kapital, angka, garis bawah, atau tanda hubung.',
            'kode.unique' => 'Kode desa sudah digunakan.',
            'nama.required' => 'Nama desa wajib diisi.',
            'nama.max' => 'Nama desa maksimal 120 karakter.',
            'kecamatan.max' => 'Nama kecamatan maksimal 120 karakter.',
            'is_active.boolean' => 'Status aktif desa tidak valid.',
        ];
    }

    protected function target(): ?Village
    {
        $village = $this->route('village');

        return $village instanceof Village ? $village : null;
    }
}
