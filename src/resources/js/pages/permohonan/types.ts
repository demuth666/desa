import type { RequestDocumentItem } from '@/components/request-documents-card';
import type { ServiceRequestStatus } from '@/components/status-badge';
import type { StatusTimelineEntry } from '@/components/status-timeline';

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
    dokumen_persyaratan: string[];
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

export type TransitionTarget = Exclude<ServiceRequestStatus, 'diterima'>;

export interface StaffRequestDetail {
    id: number;
    nomor: string;
    jenis_surat: {
        nama: string;
    };
    status: ServiceRequestStatus;
    is_final: boolean;
    sumber_label: string;
    keterangan: string | null;
    catatan: string | null;
    diterima_at: string;
    diproses_at: string | null;
    selesai_at: string | null;
    due_at: string;
    pemohon: {
        nama: string;
        nik: string;
        no_hp: string | null;
    };
    petugas: string | null;
    can_update_status: boolean;
    valid_transitions: TransitionTarget[];
    documents: RequestDocumentItem[];
    timeline: StatusTimelineEntry[];
}
