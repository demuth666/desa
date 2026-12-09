import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface Flash {
    success: string | null;
    error: string | null;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    navigation: Navigation;
    flash: Flash;
    [key: string]: unknown;
}

export interface Navigation {
    home: string;
    items: NavigationItem[];
}

export interface NavigationItem {
    title: string;
    href: string;
    icon: string;
}

export type UserRole = 'admin' | 'perangkat_desa' | 'bidang_umum' | 'admin_bidang' | 'kepala_desa' | 'warga';

export type VillageDivision = 'umum' | 'pemerintahan' | 'kesejahteraan' | 'pelayanan';

export type PhotoBackground = 'tidak_perlu' | 'biru' | 'merah' | 'bebas';

export type VerificationStatus = 'menunggu' | 'disetujui' | 'perlu_revisi';

export interface ProfileDocumentItem {
    key: string;
    label: string;
    description: string;
    accept: string;
    required_for_warga: boolean;
    uploaded: boolean;
    is_image: boolean;
    view_url: string | null;
    download_url: string | null;
}

export interface SelectOption {
    value: string;
    label: string;
}

export interface VillageOption {
    id: number;
    nama: string;
    kecamatan?: string | null;
    is_active?: boolean;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    role: UserRole;
    role_label: string;
    bidang?: VillageDivision | null;
    bidang_label?: string | null;
    desa_id?: number | null;
    desa_nama?: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}
