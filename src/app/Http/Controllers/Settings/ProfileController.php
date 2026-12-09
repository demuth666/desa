<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\EducationLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Support\ProfileDocuments;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('village:id,nama,kecamatan');

        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'bidang_label' => $user->bidang?->label(),
                'desa_nama' => $user->village?->nama,
                'nik' => $user->nik ?? '',
                'no_hp' => $user->no_hp ?? '',
                'alamat' => $user->alamat ?? '',
                'npwp' => $user->npwp ?? '',
                'pendidikan_terakhir' => $user->pendidikan_terakhir?->value ?? '',
                'documents' => ProfileDocuments::presentForUser($user),
            ],
            'educationLevels' => EducationLevel::options(),
        ]);
    }

    /**
     * Update the user's profile settings and uploaded documents.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $documentKeys = array_keys(ProfileDocuments::types());

        $user->fill(Arr::except($validated, $documentKeys));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        foreach (ProfileDocuments::types() as $key => $meta) {
            if ($request->hasFile($key)) {
                $user->{$meta['column']} = ProfileDocuments::storeUpload(
                    $user,
                    $key,
                    $request->file($key),
                );
            }
        }

        $user->save();

        return to_route('profile.edit')->with('success', 'Profil dan berkas berhasil disimpan.');
    }

    /**
     * Serve or download one of the authenticated user's profile documents.
     */
    public function showDocument(Request $request, string $jenis): BinaryFileResponse|StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ProfileDocuments::serve($request, $user, $jenis);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
