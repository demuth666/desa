<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\DeleteUser;
use App\Enums\UserRole;
use App\Enums\VillageDivision;
use App\Http\Requests\User\ResetUserPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UpdateUserStatusRequest;
use App\Models\User;
use App\Models\Village;
use App\Support\Nik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly DeleteUser $deleteUser) {}

    /**
     * Show the user management page.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $desaFilter = $request->query('desa_id');
        $desaId = is_numeric($desaFilter) ? (int) $desaFilter : null;

        $users = User::query()
            ->with('village:id,nama')
            ->withServiceHistory()
            ->when(
                $desaId !== null,
                fn ($query) => $query->where('desa_id', $desaId),
            )
            ->orderByRaw(
                'CASE role WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 WHEN ? THEN 5 ELSE 6 END',
                [
                    UserRole::Admin->value,
                    UserRole::BidangUmum->value,
                    UserRole::AdminBidang->value,
                    UserRole::PerangkatDesa->value,
                    UserRole::KepalaDesa->value,
                ],
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => $this->toRow($user));

        $villages = Village::query()
            ->orderByDesc('is_active')
            ->orderBy('nama')
            ->get(['id', 'nama', 'kecamatan', 'is_active'])
            ->map(static fn (Village $village): array => [
                'id' => $village->id,
                'nama' => $village->nama,
                'kecamatan' => $village->kecamatan,
                'is_active' => $village->is_active,
            ]);

        return Inertia::render('pengguna/index', [
            'users' => $users,
            'divisions' => VillageDivision::options(),
            'villages' => $villages,
            'filters' => [
                'desa_id' => $desaId !== null ? (string) $desaId : '',
            ],
        ]);
    }

    /**
     * Store a new user account.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['role'] = UserRole::from($data['role']);
        $data['bidang'] = $data['role'] === UserRole::AdminBidang && filled($data['bidang'] ?? null)
            ? VillageDivision::from($data['bidang'])
            : ($data['role'] === UserRole::BidangUmum ? VillageDivision::Umum : null);
        $data['desa_id'] = $data['role'] === UserRole::Admin
            ? null
            : (filled($data['desa_id'] ?? null) ? (int) $data['desa_id'] : null);
        $data['is_active'] = true;

        User::query()->create($data);

        return to_route('pengguna.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Update an existing user's profile and role.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['nik'] ?? null)) {
            unset($data['nik']);
        }

        $data['role'] = UserRole::from($data['role']);
        $data['bidang'] = $data['role'] === UserRole::AdminBidang && filled($data['bidang'] ?? null)
            ? VillageDivision::from($data['bidang'])
            : ($data['role'] === UserRole::BidangUmum ? VillageDivision::Umum : null);
        $data['desa_id'] = $data['role'] === UserRole::Admin
            ? null
            : (filled($data['desa_id'] ?? null) ? (int) $data['desa_id'] : null);

        $user->update($data);

        return to_route('pengguna.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Activate or deactivate an account.
     */
    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        if (! $isActive && $request->user()?->cannot('deactivate', $user)) {
            return to_route('pengguna.index')->with(
                'error',
                'Anda tidak dapat menonaktifkan akun sendiri. Minta admin lain untuk melakukannya.',
            );
        }

        $user->update(['is_active' => $isActive]);

        $message = $isActive
            ? 'Akun pengguna berhasil diaktifkan.'
            : 'Akun pengguna berhasil dinonaktifkan. Pengguna tidak bisa masuk sampai diaktifkan kembali.';

        return to_route('pengguna.index')->with('success', $message);
    }

    /**
     * Replace the user's password with a new one chosen by the admin.
     */
    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update(['password' => $request->validated('password')]);

        return to_route('pengguna.index')->with('success', "Kata sandi {$user->name} berhasil direset.");
    }

    /**
     * Delete an account that has no service history.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->cannot('delete', $user)) {
            return to_route('pengguna.index')->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if (! $this->deleteUser->handle($user)) {
            return to_route('pengguna.index')->with(
                'error',
                'Pengguna ini sudah punya riwayat layanan sehingga tidak bisa dihapus. Nonaktifkan akunnya saja.',
            );
        }

        return to_route('pengguna.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function toRow(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'bidang' => $user->bidang?->value,
            'bidang_label' => $user->bidang?->label(),
            'desa_id' => $user->desa_id,
            'desa_nama' => $user->village?->nama,
            'nik_tersamar' => Nik::mask($user->nik),
            'no_hp' => $user->no_hp,
            'alamat' => $user->alamat,
            'is_active' => $user->is_active,
            'has_history' => $user->hasServiceHistory(),
        ];
    }
}
