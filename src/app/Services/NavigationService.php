<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

class NavigationService
{
    /**
     * @return list<array{title: string, href: string, icon: string}>
     */
    public function itemsFor(User $user): array
    {
        if ($user->role === UserRole::Warga) {
            return [
                $this->item('Permohonan saya', 'permohonan-saya.index', 'file-text'),
                $this->item('Ajukan permohonan', 'permohonan-saya.create', 'file-plus'),
            ];
        }

        $items = [
            $this->item('Dashboard', 'dashboard', 'layout-grid'),
            $this->item('Permohonan', 'permohonan.index', 'file-text'),
        ];

        if ($user->role !== UserRole::KepalaDesa) {
            $items[] = $this->item('Input manual', 'permohonan.create', 'file-plus');
        }

        $items[] = $this->item('Rekap', 'rekap.index', 'table-2');

        if ($user->role !== UserRole::KepalaDesa) {
            $items[] = $this->item('Impor CSV', 'impor.index', 'upload');
        }

        if ($user->role === UserRole::Admin) {
            $items[] = $this->item('Desa', 'desa.index', 'building-2');
            $items[] = $this->item('Jenis surat', 'jenis-surat.index', 'files');
            $items[] = $this->item('Pengguna', 'pengguna.index', 'users');
        }

        return $items;
    }

    public function homeFor(User $user): string
    {
        return $user->role === UserRole::Warga
            ? route('permohonan-saya.index', absolute: false)
            : route('dashboard', absolute: false);
    }

    /**
     * @return array{title: string, href: string, icon: string}
     */
    private function item(string $title, string $route, string $icon): array
    {
        return [
            'title' => $title,
            'href' => route($route, absolute: false),
            'icon' => $icon,
        ];
    }
}
