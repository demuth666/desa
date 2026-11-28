import { type UserRole } from '@/types';

export interface ManagedUser {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    nik_tersamar: string;
    no_hp: string | null;
    alamat: string | null;
    is_active: boolean;
    has_history: boolean;
}
