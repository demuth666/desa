import type { ServiceRequestStatus } from '@/components/status-badge';

export type RequestSource = 'warga' | 'manual' | 'import';

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface FilterOption<T extends string = string> {
    value: T;
    label: string;
}

export interface LetterTypeFilterOption {
    id: number;
    nama: string;
    is_active: boolean;
}

export interface LetterTypeOption {
    id: number;
    nama: string;
    sla_jam: number;
}

export interface StaffRequestSummary {
    id: number;
    nomor: string;
    nama_pemohon: string;
    nik: string;
    jenis_surat: string;
    status: ServiceRequestStatus;
    sumber: RequestSource;
    sumber_label: string;
    diterima_at: string;
    due_at: string;
}

export interface StaffRequestFilters {
    q: string;
    status: string;
    jenis_surat_id: string;
    sumber: string;
    [key: string]: string;
}
