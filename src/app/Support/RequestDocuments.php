<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\LetterType;
use App\Models\RequestDocument;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RequestDocuments
{
    public const MAX_FILE_SIZE_KB = 2048;

    /**
     * Build dynamic validation rules and messages for a letter type's documents.
     *
     * @return array{
     *     rules: array<string, ValidationRule|array<mixed>|string>,
     *     messages: array<string, string>
     * }
     */
    public static function validationRules(?LetterType $letterType, bool $required): array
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

        $rules = [
            'dokumen' => [$required ? 'required' : 'nullable', 'array'],
        ];

        $messages = [
            'dokumen.required' => 'Seluruh dokumen persyaratan wajib diunggah.',
            'dokumen.array' => 'Daftar dokumen unggahan tidak valid.',
        ];

        foreach ($requirements as $index => $label) {
            $key = 'dokumen.'.$index;
            $rules[$key] = [
                $required ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:'.self::MAX_FILE_SIZE_KB,
            ];

            if ($required) {
                $messages[$key.'.required'] = 'Dokumen '.$label.' wajib diunggah.';
            }

            $messages[$key.'.file'] = 'Berkas '.$label.' tidak valid.';
            $messages[$key.'.mimes'] = 'Berkas '.$label.' harus berformat PDF, JPG, JPEG, atau PNG.';
            $messages[$key.'.max'] = 'Ukuran berkas '.$label.' maksimal 2 MB.';
        }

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
     * Format a stored document for Inertia detail pages.
     *
     * @return array{
     *     id: int,
     *     nama_dokumen: string,
     *     nama_file: string,
     *     mime_type: string,
     *     ukuran_byte: int,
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
        abort_if($document->permohonan_id !== $serviceRequest->id, 404);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        $filename = basename($document->nama_file) ?: 'dokumen';

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($document->path, $filename, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $fallbackName = preg_replace('/[^\x20-\x7E]/', '_', $filename) ?: 'dokumen';

        return response()->file(Storage::disk('local')->path($document->path), [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $filename,
                $fallbackName,
            ),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
