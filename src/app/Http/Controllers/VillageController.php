<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\DeleteVillage;
use App\Http\Requests\Village\StoreVillageRequest;
use App\Http\Requests\Village\UpdateVillageRequest;
use App\Http\Requests\Village\UpdateVillageStatusRequest;
use App\Models\Village;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VillageController extends Controller
{
    public function __construct(private readonly DeleteVillage $deleteVillage) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', Village::class);

        $villages = Village::query()
            ->withUsageCounts()
            ->orderByDesc('is_active')
            ->orderBy('nama')
            ->get()
            ->map(static fn (Village $village): array => [
                'id' => $village->id,
                'kode' => $village->kode,
                'nama' => $village->nama,
                'kecamatan' => $village->kecamatan,
                'is_active' => $village->is_active,
                'users_count' => (int) $village->users_count,
                'service_requests_count' => (int) $village->service_requests_count,
                'has_related_data' => $village->hasRelatedData(),
            ]);

        return Inertia::render('desa/index', [
            'villages' => $villages,
        ]);
    }

    public function store(StoreVillageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

        Village::query()->create($data);

        return to_route('desa.index')->with('success', 'Desa berhasil ditambahkan.');
    }

    public function update(UpdateVillageRequest $request, Village $village): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : $village->is_active;

        $village->update($data);

        return to_route('desa.index')->with('success', 'Data desa berhasil diperbarui.');
    }

    public function updateStatus(UpdateVillageStatusRequest $request, Village $village): RedirectResponse
    {
        $isActive = $request->boolean('is_active');
        $village->update(['is_active' => $isActive]);

        $message = $isActive
            ? 'Desa berhasil diaktifkan.'
            : 'Desa berhasil dinonaktifkan. Desa tidak muncul pada pendaftaran warga baru.';

        return to_route('desa.index')->with('success', $message);
    }

    public function destroy(Village $village): RedirectResponse
    {
        Gate::authorize('delete', $village);

        if (! $this->deleteVillage->handle($village)) {
            return to_route('desa.index')->with(
                'error',
                'Desa ini sudah memiliki pengguna atau permohonan sehingga tidak bisa dihapus. Nonaktifkan saja.',
            );
        }

        return to_route('desa.index')->with('success', 'Desa berhasil dihapus.');
    }
}
