<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\Village;
use App\Support\RequestDocuments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualServiceRequestRequest extends FormRequest
{
    private ?LetterType $resolvedLetterType = null;

    private bool $letterTypeLoaded = false;

    public function authorize(): bool
    {
        return $this->user()?->can('createManual', ServiceRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $documentValidation = RequestDocuments::validationRules($this->selectedLetterType(), false);

        $actor = $this->user();
        $requiresVillage = $actor !== null
            && $actor->role === UserRole::Admin
            && Village::query()->where('is_active', true)->exists();

        return array_merge([
            'desa_id' => [
                Rule::requiredIf($requiresVillage),
                'nullable',
                'integer',
                Rule::exists(Village::class, 'id')->where('is_active', true),
            ],
            'nama_pemohon' => ['required', 'string', 'max:255'],
            'nik_pemohon' => ['required', 'string', 'digits:16'],
            'no_hp_pemohon' => ['required', 'string', 'max:20'],
            'jenis_surat_id' => [
                'required',
                'integer',
                Rule::exists(LetterType::class, 'id')->where('is_active', true),
            ],
            'keterangan' => ['required', 'string', 'max:1000'],
            'diterima_at' => ['nullable', 'date'],
        ], $documentValidation['rules']);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $documentValidation = RequestDocuments::validationRules($this->selectedLetterType(), false);

        return array_merge([
            'desa_id.required' => 'Desa tujuan wajib dipilih.',
            'desa_id.integer' => 'Desa yang dipilih tidak valid.',
            'desa_id.exists' => 'Desa yang dipilih tidak ditemukan atau tidak aktif.',
            'nama_pemohon.required' => 'Nama pemohon wajib diisi.',
            'nama_pemohon.string' => 'Nama pemohon harus berupa teks.',
            'nama_pemohon.max' => 'Nama pemohon maksimal 255 karakter.',
            'nik_pemohon.required' => 'NIK wajib diisi.',
            'nik_pemohon.string' => 'NIK harus berupa teks.',
            'nik_pemohon.digits' => 'NIK harus terdiri dari 16 digit.',
            'no_hp_pemohon.required' => 'Nomor HP wajib diisi.',
            'no_hp_pemohon.string' => 'Nomor HP harus berupa teks.',
            'no_hp_pemohon.max' => 'Nomor HP maksimal 20 karakter.',
            'jenis_surat_id.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat tidak tersedia. Pilih jenis surat lain.',
            'keterangan.required' => 'Keperluan permohonan wajib diisi.',
            'keterangan.string' => 'Keperluan permohonan harus berupa teks.',
            'keterangan.max' => 'Keperluan permohonan maksimal 1000 karakter.',
            'diterima_at.date' => 'Waktu diterima tidak valid.',
        ], $documentValidation['messages']);
    }

    private function selectedLetterType(): ?LetterType
    {
        if ($this->letterTypeLoaded) {
            return $this->resolvedLetterType;
        }

        $this->letterTypeLoaded = true;
        $letterTypeId = $this->input('jenis_surat_id');

        if (! is_numeric($letterTypeId)) {
            return null;
        }

        return $this->resolvedLetterType = LetterType::query()
            ->where('is_active', true)
            ->find((int) $letterTypeId);
    }
}
