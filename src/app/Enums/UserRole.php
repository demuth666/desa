<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case PerangkatDesa = 'perangkat_desa';
    case BidangUmum = 'bidang_umum';
    case AdminBidang = 'admin_bidang';
    case KepalaDesa = 'kepala_desa';
    case Warga = 'warga';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::PerangkatDesa => 'Perangkat Desa',
            self::BidangUmum => 'Bidang Umum',
            self::AdminBidang => 'Admin Bidang',
            self::KepalaDesa => 'Kepala Desa',
            self::Warga => 'Warga',
        };
    }

    /**
     * Roles that can view staff pages (dashboard, requests, reports).
     *
     * @return list<self>
     */
    public static function staffRoles(): array
    {
        return [
            self::Admin,
            self::PerangkatDesa,
            self::BidangUmum,
            self::AdminBidang,
            self::KepalaDesa,
        ];
    }

    /**
     * Roles that can handle, verify, and process service requests.
     *
     * @return list<self>
     */
    public static function officerRoles(): array
    {
        return [
            self::Admin,
            self::PerangkatDesa,
            self::BidangUmum,
            self::AdminBidang,
        ];
    }

    /**
     * @return list<string>
     */
    public static function officerRoleValues(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::officerRoles(),
        );
    }

    public function isStaff(): bool
    {
        return in_array($this, self::staffRoles(), true);
    }

    public function isOfficer(): bool
    {
        return in_array($this, self::officerRoles(), true);
    }
}
