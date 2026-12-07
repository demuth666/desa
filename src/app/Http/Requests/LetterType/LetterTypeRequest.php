<?php

declare(strict_types=1);

namespace App\Http\Requests\LetterType;

use App\Enums\PhotoBackground;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class LetterTypeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode'))) {
            $this->merge(['kode' => strtoupper(trim($this->input('kode')))]);
        }

        $requirements = $this->input('dokumen_persyaratan');

        if (is_array($requirements)) {
            $this->merge([
                'dokumen_persyaratan' => array_values(array_map(
                    static fn (mixed $item): mixed => is_string($item) ? trim($item) : $item,
                    $requirements,
                )),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $uniqueCode = Rule::unique(LetterType::class, 'kode');
        $letterType = $this->letterType();

        if ($letterType !== null) {
            $uniqueCode->ignore($letterType);
        }

        return [
            'kode' => [
                'required',
                'string',
                'max:30',
                'alpha_dash:ascii',
                $uniqueCode,
            ],
            'nama' => ['required', 'string', 'max:255'],
            'sla_jam' => ['required', 'integer', 'min:1'],
            'bidang' => ['sometimes', 'nullable', Rule::enum(VillageDivision::class)],
            'warna_pas_foto' => ['sometimes', 'nullable', Rule::enum(PhotoBackground::class)],
            'dokumen_persyaratan' => ['nullable', 'array', 'max:15'],
            'dokumen_persyaratan.*' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode jenis surat wajib diisi.',
            'kode.string' => 'Kode jenis surat harus berupa teks.',
            'kode.max' => 'Kode jenis surat maksimal 30 karakter.',
            'kode.alpha_dash' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'kode.unique' => 'Kode jenis surat sudah dipakai.',
            'nama.required' => 'Nama jenis surat wajib diisi.',
            'nama.string' => 'Nama jenis surat harus berupa teks.',
            'nama.max' => 'Nama jenis surat maksimal 255 karakter.',
            'sla_jam.required' => 'Batas waktu layanan wajib diisi.',
            'sla_jam.integer' => 'Batas waktu layanan harus berupa angka bulat.',
            'sla_jam.min' => 'Batas waktu layanan minimal 1 jam.',
            'bidang.enum' => 'Bidang pengelola tidak valid.',
            'warna_pas_foto.enum' => 'Ketentuan warna pas foto tidak valid.',
            'dokumen_persyaratan.array' => 'Daftar dokumen persyaratan tidak valid.',
            'dokumen_persyaratan.max' => 'Maksimal 15 dokumen persyaratan per jenis surat.',
            'dokumen_persyaratan.*.required' => 'Nama dokumen persyaratan tidak boleh kosong.',
            'dokumen_persyaratan.*.string' => 'Nama dokumen persyaratan harus berupa teks.',
            'dokumen_persyaratan.*.max' => 'Nama dokumen persyaratan maksimal 120 karakter.',
            'dokumen_persyaratan.*.distinct' => 'Nama dokumen persyaratan tidak boleh duplikat.',
            'is_active.boolean' => 'Status aktif tidak valid.',
        ];
    }

    protected function letterType(): ?LetterType
    {
        $letterType = $this->route('letterType');

        return $letterType instanceof LetterType ? $letterType : null;
    }
}
