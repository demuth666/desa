<?php

declare(strict_types=1);

namespace App\Http\Requests\ServiceRequest;

use App\Enums\PhotoBackground;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\RequestDocuments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOwnServiceRequestRequest extends FormRequest
{
    private ?LetterType $resolvedLetterType = null;

    private bool $letterTypeLoaded = false;

    public function authorize(): bool
    {
        return $this->user()?->can('create', ServiceRequest::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->user();
        $documentValidation = RequestDocuments::validationRules($this->selectedLetterType(), true, $user);

        return array_merge([
            'jenis_surat_id' => [
                'required',
                'integer',
                Rule::exists(LetterType::class, 'id')->where('is_active', true),
            ],
            'keterangan' => ['required', 'string', 'max:1000'],
            'pilihan_pas_foto' => ['nullable', Rule::in(['pas_foto_biru', 'pas_foto_merah'])],
        ], $documentValidation['rules']);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $letterType = $this->selectedLetterType();
            /** @var User|null $user */
            $user = $this->user();

            if ($letterType === null || $user === null) {
                return;
            }

            $background = $letterType->warna_pas_foto ?? PhotoBackground::TidakPerlu;

            if ($background === PhotoBackground::TidakPerlu) {
                return;
            }

            $preferred = is_string($this->input('pilihan_pas_foto')) ? $this->input('pilihan_pas_foto') : null;
            $hasProfilePhoto = RequestDocuments::resolveProfilePhotoKey($letterType, $user, $preferred) !== null;

            if ($hasProfilePhoto) {
                return;
            }

            $uploadedFiles = $this->file('dokumen', []);

            foreach ($letterType->requiredDocuments() as $index => $label) {
                if (preg_match('/pas\s*foto/i', $label) === 1
                    && is_array($uploadedFiles)
                    && ($uploadedFiles[$index] ?? null) instanceof UploadedFile) {
                    return;
                }
            }

            $label = match ($background) {
                PhotoBackground::Biru => 'Pas Foto 3x4 Latar Biru',
                PhotoBackground::Merah => 'Pas Foto 3x4 Latar Merah',
                PhotoBackground::Bebas => 'Pas Foto 3x4 (Latar Biru atau Merah)',
                PhotoBackground::TidakPerlu => '',
            };

            $validator->errors()->add(
                'pas_foto',
                'Jenis surat ini memerlukan '.$label.'. Silakan unggah terlebih dahulu melalui halaman Profil.',
            );
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var User|null $user */
        $user = $this->user();
        $documentValidation = RequestDocuments::validationRules($this->selectedLetterType(), true, $user);

        return array_merge([
            'jenis_surat_id.required' => 'Jenis surat wajib dipilih.',
            'jenis_surat_id.integer' => 'Jenis surat yang dipilih tidak valid.',
            'jenis_surat_id.exists' => 'Jenis surat tidak tersedia. Pilih jenis surat lain.',
            'keterangan.required' => 'Keperluan permohonan wajib diisi.',
            'keterangan.string' => 'Keperluan permohonan harus berupa teks.',
            'keterangan.max' => 'Keperluan permohonan maksimal 1000 karakter.',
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
