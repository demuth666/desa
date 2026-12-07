<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PhotoBackground;
use App\Models\LetterType;
use App\Models\RequestDocument;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RequestDocuments
{
    public const MAX_FILE_SIZE_KB = 2048;

    /**
     * Determine whether a letter requirement label can be satisfied from the user's profile.
     */
    public static function profileKeyForRequirement(string $label, ?LetterType $letterType, ?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $normalized = trim($label);

        if (preg_match('/^(foto|fotokopi|scan)?\s*ktp$/i', $normalized) === 1) {
            return self::hasProfileFile($user, 'foto_ktp') ? 'foto_ktp' : null;
        }

        if (preg_match('/^(foto|fotokopi|kartu|dokumen)?\s*npwp$/i', $normalized) === 1) {
            return self::hasProfileFile($user, 'foto_npwp') ? 'foto_npwp' : null;
        }

        if (preg_match('/pas\s*foto/i', $normalized) === 1) {
            return self::resolveProfilePhotoKey($letterType, $user);
        }

        return null;
    }

    public static function resolveProfilePhotoKey(?LetterType $letterType, User $user, ?string $preferred = null): ?string
    {
        $background = $letterType?->warna_pas_foto ?? PhotoBackground::TidakPerlu;

        if ($background === PhotoBackground::Biru) {
            return self::hasProfileFile($user, 'pas_foto_biru') ? 'pas_foto_biru' : null;
        }

        if ($background === PhotoBackground::Merah) {
            return self::hasProfileFile($user, 'pas_foto_merah') ? 'pas_foto_merah' : null;
        }

        if ($preferred === 'pas_foto_biru' && self::hasProfileFile($user, 'pas_foto_biru')) {
            return 'pas_foto_biru';
        }

        if ($preferred === 'pas_foto_merah' && self::hasProfileFile($user, 'pas_foto_merah')) {
            return 'pas_foto_merah';
        }

        if (self::hasProfileFile($user, 'pas_foto_biru')) {
            return 'pas_foto_biru';
        }

        if (self::hasProfileFile($user, 'pas_foto_merah')) {
            return 'pas_foto_merah';
        }

        return null;
    }

    public static function hasProfileFile(User $user, string $key): bool
    {
        $types = ProfileDocuments::types();

        if (! isset($types[$key])) {
            return false;
        }

        $path = $user->{$types[$key]['column']};

        return is_string($path) && $path !== '' && Storage::disk(ProfileDocuments::disk())->exists($path);
    }

    /**
     * Build dynamic validation rules and messages for a letter type's documents.
     *
     * @return array{
     *     rules: array<string, ValidationRule|array<mixed>|string>,
     *     messages: array<string, string>
     * }
     */
    public static function validationRules(?LetterType $letterType, bool $required, ?User $user = null): array
    {
        $requirements = $letterType?->requiredDocuments() ?? [];

        if ($requirements === []) {
            return [
                'rules' => [
                    'dokumen' => ['nullable', 'array'],
                ],
                'messages' => [
                    'dokumen.array' => 'Daftar dokumen unggahan tidak valid.',
                ],
            ];
        }

        $anyDirectRequired = false;
        $rules = [];
        $messages = [
            'dokumen.required' => 'Seluruh dokumen persyaratan wajib diunggah.',
            'dokumen.array' => 'Daftar dokumen unggahan tidak valid.',
        ];

        foreach ($requirements as $index => $label) {
            $key = 'dokumen.'.$index;
            $satisfiedByProfile = $required && self::profileKeyForRequirement($label, $letterType, $user) !== null;
            $itemRequired = $required && ! $satisfiedByProfile;

            if ($itemRequired) {
                $anyDirectRequired = true;
            }

            $rules[$key] = [
                $itemRequired ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:'.self::MAX_FILE_SIZE_KB,
            ];

            if ($itemRequired) {
                $messages[$key.'.required'] = 'Dokumen '.$label.' wajib diunggah.';
            }

            $messages[$key.'.file'] = 'Berkas '.$label.' tidak valid.';
            $messages[$key.'.mimes'] = 'Berkas '.$label.' harus berformat PDF, JPG, JPEG, atau PNG.';
            $messages[$key.'.max'] = 'Ukuran berkas '.$label.' maksimal 2 MB.';
        }

        $rules = array_merge([
            'dokumen' => [$anyDirectRequired ? 'required' : 'nullable', 'array'],
        ], $rules);

        return [
            'rules' => $rules,
            'messages' => $messages,
        ];
    }

    /**
     * Pair uploaded files with the active letter type's document labels.
     *
     * @return list<array{nama_dokumen: string, file: UploadedFile}>
     */
    public static function extractUploads(Request $request, LetterType $letterType): array
    {
        $files = $request->file('dokumen', []);

        if (! is_array($files)) {
            return [];
        }

        $uploads = [];

        foreach ($letterType->requiredDocuments() as $index => $label) {
            $file = $files[$index] ?? null;

            if ($file instanceof UploadedFile) {
                $uploads[] = [
                    'nama_dokumen' => $label,
                    'file' => $file,
                ];
            }
        }

        return $uploads;
    }

    /**
     * Determine which profile documents should be snapshotted into the request.
     *
     * @return list<array{key: string, label: string}>
     */
    public static function extractProfileAttachments(Request $request, LetterType $letterType, User $user): array
    {
        $files = $request->file('dokumen', []);
        $attachments = [];
        $usedKeys = [];

        foreach ($letterType->requiredDocuments() as $index => $label) {
            if (is_array($files) && ($files[$index] ?? null) instanceof UploadedFile) {
                continue;
            }

            $profileKey = self::profileKeyForRequirement($label, $letterType, $user);

            if ($profileKey !== null) {
                $attachments[] = [
                    'key' => $profileKey,
                    'label' => $label,
                ];
                $usedKeys[] = $profileKey;
            }
        }

        $background = $letterType->warna_pas_foto ?? PhotoBackground::TidakPerlu;

        if ($background !== PhotoBackground::TidakPerlu) {
            $preferred = is_string($request->input('pilihan_pas_foto')) ? $request->input('pilihan_pas_foto') : null;
            $photoKey = self::resolveProfilePhotoKey($letterType, $user, $preferred);

            if ($photoKey !== null && ! in_array($photoKey, $usedKeys, true)) {
                $attachments[] = [
                    'key' => $photoKey,
                    'label' => ProfileDocuments::types()[$photoKey]['label'],
                ];
            }
        }

        return $attachments;
    }

    /**
     * Format a stored document for Inertia detail pages.
     *
     * @return array{
     *     id: int,
     *     nama_dokumen: string,
     *     nama_file: string,
     *     mime_type: string,
     *     ukuran_byte: int,
     *     sumber: string,
     *     perlu_revisi: bool,
     *     catatan_revisi: string|null,
     *     view_url: string,
     *     download_url: string
     * }
     */
    public static function present(RequestDocument $document, string $routeName, ServiceRequest $serviceRequest): array
    {
        return [
            'id' => $document->id,
            'nama_dokumen' => $document->nama_dokumen,
            'nama_file' => $document->nama_file,
            'mime_type' => $document->mime_type,
            'ukuran_byte' => $document->ukuran_byte,
            'sumber' => $document->sumber ?? 'unggah',
            'perlu_revisi' => (bool) $document->perlu_revisi,
            'catatan_revisi' => $document->catatan_revisi,
            'view_url' => route($routeName, [
                'serviceRequest' => $serviceRequest->id,
                'document' => $document->id,
            ]),
            'download_url' => route($routeName, [
                'serviceRequest' => $serviceRequest->id,
                'document' => $document->id,
                'download' => 1,
            ]),
        ];
    }

    /**
     * Stream an uploaded document inline or as an attachment after verifying ownership.
     */
    public static function serve(Request $request, ServiceRequest $serviceRequest, RequestDocument $document): BinaryFileResponse|StreamedResponse
    {
        $storage = Storage::disk(ProfileDocuments::disk());

        abort_if($document->permohonan_id !== $serviceRequest->id, 404);
        abort_unless($storage->exists($document->path), 404);

        $filename = basename($document->nama_file) ?: 'dokumen';

        if ($request->boolean('download')) {
            return $storage->download($document->path, $filename, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $storage->response($document->path, $filename, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }
}
