<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\NavigationService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(private readonly NavigationService $navigation) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $user?->loadMissing('village:id,nama');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => [
                'message' => 'Pelayanan desa yang cepat, transparan, dan terukur.',
                'author' => 'SIMPEL-DESA',
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'bidang' => $user->bidang?->value,
                    'bidang_label' => $user->bidang?->label(),
                    'desa_id' => $user->desa_id,
                    'desa_nama' => $user->village?->nama,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ] : null,
            ],
            'navigation' => [
                'home' => $user ? $this->navigation->homeFor($user) : route('home', absolute: false),
                'items' => $user ? $this->navigation->itemsFor($user) : [],
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
        ];
    }
}
