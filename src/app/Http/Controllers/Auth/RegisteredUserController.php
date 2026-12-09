<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Models\Village;
use App\Services\NavigationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly NavigationService $navigation) {}

    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register', [
            'villages' => Village::query()
                ->where('is_active', true)
                ->orderBy('nama')
                ->get(['id', 'nama', 'kecamatan'])
                ->map(static fn (Village $village): array => [
                    'id' => $village->id,
                    'nama' => $village->nama,
                    'kecamatan' => $village->kecamatan,
                ]),
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->validated(),
            'role' => UserRole::Warga,
            'is_active' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect($this->navigation->homeFor($user));
    }
}
