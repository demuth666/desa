<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProfileDocuments
{
    public const MAX_FILE_SIZE_KB = 2048;

    public static function disk(): string
    {
        return (string) config('filesystems.default', 'local');
    }

    /**
     * @return array<string, array{
     *     column: string,
     *     label: string,
     *     description: string,
     *     mimes: string,
     *     accept: string,
     *     required_for_warga: bool
     * }>
     */
    public static function types(): array
    {
        return [
            'foto_ktp' => [
                'column' => 'foto_ktp_path',
                'label' => 'Foto KTP',
                'description' => 'Foto atau pindaian KTP asli yang terbaca jelas (JPG, PNG, atau PDF).',
                'mimes' => 'pdf,jpg,jpeg,png',
                'accept' => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
                'required_for_warga' => true,
            ],
            'pas_foto_biru' => [
                'column' => 'pas_foto_biru_path',
                'label' => 'Pas Foto 3x4 Latar Biru',
                'description' => 'Pas foto atau swafoto 3x4 berlatar biru untuk surat yang mensyaratkan latar biru.',
                'mimes' => 'jpg,jpeg,png',
                'accept' => '.jpg,.jpeg,.png,image/jpeg,image/png',
                'required_for_warga' => false,
            ],
            'pas_foto_merah' => [
                'column' => 'pas_foto_merah_path',
                'label' => 'Pas Foto 3x4 Latar Merah',
                'description' => 'Pas foto atau swafoto 3x4 berlatar merah untuk surat yang mensyaratkan latar merah.',
                'mimes' => 'jpg,jpeg,png',
                'accept' => '.jpg,.jpeg,.png,image/jpeg,image/png',
                'required_for_warga' => false,
            ],
            'foto_npwp' => [
                'column' => 'foto_npwp_path',
                'label' => 'Dokumen / Foto NPWP (opsional)',
                'description' => 'Unggah kartu atau dokumen NPWP bila sudah memiliki (JPG, PNG, atau PDF).',
                'mimes' => 'pdf,jpg,jpeg,png',
                'accept' => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
                'required_for_warga' => false,
            ],
            'dokumen_pendidikan' => [
                'column' => 'dokumen_pendidikan_path',
                'label' => 'Ijazah / Pendidikan Terakhir (opsional)',
                'description' => 'Unggah ijazah atau surat keterangan pendidikan terakhir (JPG, PNG, atau PDF).',
                'mimes' => 'pdf,jpg,jpeg,png',
                'accept' => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
                'required_for_warga' => false,
            ],
        ];
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     accept: string,
     *     required_for_warga: bool,
     *     uploaded: bool,
     *     is_image: bool,
     *     view_url: string|null,
     *     download_url: string|null
     * }>
     */
    public static function presentForUser(
        User $user,
        string $routeName = 'profile.document.show',
        array $extraParams = [],
    ): array {
        $items = [];
        $storage = Storage::disk(self::disk());

        foreach (self::types() as $key => $meta) {
            $path = $user->{$meta['column']};
            $uploaded = is_string($path) && $path !== '' && $storage->exists($path);
            $extension = $uploaded ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);

            $items[] = [
                'key' => $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'accept' => $meta['accept'],
                'required_for_warga' => $meta['required_for_warga'],
                'uploaded' => $uploaded,
                'is_image' => $isImage,
                'view_url' => $uploaded ? route($routeName, [...$extraParams, 'jenis' => $key]) : null,
                'download_url' => $uploaded ? route($routeName, [...$extraParams, 'jenis' => $key, 'download' => 1]) : null,
            ];
        }

        return $items;
    }

    public static function storeUpload(User $user, string $key, UploadedFile $file): string
    {
        $types = self::types();

        if (! isset($types[$key])) {
            throw new RuntimeException('Jenis berkas profil tidak dikenali.');
        }

        $column = $types[$key]['column'];
        $previousPath = $user->{$column};

        $disk = self::disk();
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $filename = $key.'-'.Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs('profil/'.$user->id, $filename, $disk);

        if ($path === false) {
            throw new RuntimeException('Berkas profil gagal disimpan.');
        }

        if (is_string($previousPath) && $previousPath !== '' && $previousPath !== $path) {
            Storage::disk($disk)->delete($previousPath);
        }

        return $path;
    }

    public static function serve(Request $request, User $user, string $key): BinaryFileResponse|StreamedResponse
    {
        $types = self::types();
        abort_unless(isset($types[$key]), 404);

        $storage = Storage::disk(self::disk());
        $path = $user->{$types[$key]['column']};
        abort_unless(is_string($path) && $path !== '' && $storage->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: 'bin';
        $filename = $key.'.'.$extension;

        if ($request->boolean('download')) {
            return $storage->download($path, $filename, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $storage->response($path, $filename, [
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /**
     * Copy a user's stored profile document into a service request's private folder.
     *
     * @return array{
     *     nama_dokumen: string,
     *     nama_file: string,
     *     path: string,
     *     mime_type: string,
     *     ukuran_byte: int,
     *     sumber: string
     * }|null
     */
    public static function snapshotToRequest(User $user, string $key, ServiceRequest $serviceRequest, string $label): ?array
    {
        $types = self::types();

        if (! isset($types[$key])) {
            return null;
        }

        $storage = Storage::disk(self::disk());
        $sourcePath = $user->{$types[$key]['column']};

        if (! is_string($sourcePath) || $sourcePath === '' || ! $storage->exists($sourcePath)) {
            return null;
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION)) ?: 'bin';
        $targetFilename = Str::uuid()->toString().'.'.$extension;
        $targetPath = 'permohonan/'.$serviceRequest->id.'/'.$targetFilename;

        $copied = $storage->copy($sourcePath, $targetPath);

        if (! $copied) {
            return null;
        }

        return [
            'nama_dokumen' => Str::limit($label, 150, ''),
            'nama_file' => Str::slug($label).'.'.$extension,
            'path' => $targetPath,
            'mime_type' => $storage->mimeType($targetPath) ?: 'application/octet-stream',
            'ukuran_byte' => (int) ($storage->size($targetPath) ?: 0),
            'sumber' => 'profil',
        ];
    }
}
