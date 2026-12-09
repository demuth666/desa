<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\DeleteLetterType;
use App\Enums\PhotoBackground;
use App\Enums\VillageDivision;
use App\Http\Requests\LetterType\StoreLetterTypeRequest;
use App\Http\Requests\LetterType\UpdateLetterTypeRequest;
use App\Http\Requests\LetterType\UpdateLetterTypeStatusRequest;
use App\Models\LetterType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LetterTypeController extends Controller
{
    public function __construct(private readonly DeleteLetterType $deleteLetterType) {}

    /**
     * Show the letter type management page.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', LetterType::class);

        $letterTypes = LetterType::query()
            ->withCount(['serviceRequests' => fn (Builder $query) => $query->withTrashed()])
            ->orderByDesc('is_active')
            ->orderBy('nama')
            ->get()
            ->map(fn (LetterType $letterType): array => [
                'id' => $letterType->id,
                'kode' => $letterType->kode,
                'nama' => $letterType->nama,
                'sla_jam' => $letterType->sla_jam,
                'bidang' => $letterType->bidang?->value ?? VillageDivision::Pelayanan->value,
                'bidang_label' => $letterType->bidang?->label() ?? VillageDivision::Pelayanan->label(),
                'warna_pas_foto' => $letterType->warna_pas_foto?->value ?? PhotoBackground::TidakPerlu->value,
                'warna_pas_foto_label' => $letterType->warna_pas_foto?->label() ?? PhotoBackground::TidakPerlu->label(),
                'dokumen_persyaratan' => $letterType->requiredDocuments(),
                'is_active' => $letterType->is_active,
                'permohonan_count' => $letterType->service_requests_count,
            ]);

        return Inertia::render('jenis-surat/index', [
            'letterTypes' => $letterTypes,
            'divisions' => VillageDivision::options(),
        ]);
    }

    /**
     * Store a new letter type.
     */
    public function store(StoreLetterTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['bidang'] = VillageDivision::from((string) ($data['bidang'] ?? VillageDivision::Pelayanan->value));
        $data['warna_pas_foto'] = PhotoBackground::from((string) ($data['warna_pas_foto'] ?? PhotoBackground::TidakPerlu->value));
        $data['dokumen_persyaratan'] = array_values($data['dokumen_persyaratan'] ?? []);
        $data['is_active'] = $request->boolean('is_active', true);

        LetterType::query()->create($data);

        return to_route('jenis-surat.index')->with('success', 'Jenis surat berhasil ditambahkan.');
    }

    /**
     * Update an existing letter type.
     */
    public function update(UpdateLetterTypeRequest $request, LetterType $letterType): RedirectResponse
    {
        $data = $request->validated();
        $data['bidang'] = VillageDivision::from((string) ($data['bidang'] ?? $letterType->bidang?->value ?? VillageDivision::Pelayanan->value));
        $data['warna_pas_foto'] = PhotoBackground::from(
            (string) ($data['warna_pas_foto'] ?? $letterType->warna_pas_foto?->value ?? PhotoBackground::TidakPerlu->value),
        );
        $data['dokumen_persyaratan'] = array_values($data['dokumen_persyaratan'] ?? []);
        $data['is_active'] = $request->boolean('is_active', $letterType->is_active);

        $letterType->update($data);

        return to_route('jenis-surat.index')->with('success', 'Jenis surat berhasil diperbarui.');
    }

    /**
     * Activate or deactivate a letter type without deleting its history.
     */
    public function updateStatus(UpdateLetterTypeStatusRequest $request, LetterType $letterType): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        $letterType->update(['is_active' => $isActive]);

        $message = $isActive
            ? 'Jenis surat berhasil diaktifkan.'
            : 'Jenis surat berhasil dinonaktifkan.';

        return to_route('jenis-surat.index')->with('success', $message);
    }

    /**
     * Delete a letter type only when no request has used it.
     */
    public function destroy(LetterType $letterType): RedirectResponse
    {
        Gate::authorize('delete', $letterType);

        if (! $this->deleteLetterType->handle($letterType)) {
            return to_route('jenis-surat.index')->with(
                'error',
                'Jenis surat sudah dipakai permohonan sehingga tidak bisa dihapus. Nonaktifkan saja agar tidak muncul di pilihan baru.',
            );
        }

        return to_route('jenis-surat.index')->with('success', 'Jenis surat berhasil dihapus.');
    }
}
