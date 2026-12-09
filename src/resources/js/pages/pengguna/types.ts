import { type UserRole, type VillageDivision } from '@/types';

export interface ManagedUser {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    bidang: VillageDivision | null;
    bidang_label: string | null;
    desa_id: number | null;
    desa_nama: string | null;
    nik_tersamar: string;
    no_hp: string | null;
    alamat: string | null;
    is_active: boolean;
    has_history: boolean;
}
