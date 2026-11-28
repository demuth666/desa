import type { ServiceRequestStatus } from '@/components/status-badge';

export interface TimelinePreviewEntry {
    status: ServiceRequestStatus;
    status_label: string;
    created_at: string | null;
}

export interface TimelineEntry extends TimelinePreviewEntry {
    id: number;
    actor: string | null;
    catatan: string | null;
}

export interface OwnRequestSummary {
    id: number;
    nomor: string;
    jenis_surat: string;
    status: ServiceRequestStatus;
    keterangan: string | null;
    diterima_at: string;
    due_at: string;
    timeline: TimelinePreviewEntry[];
}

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

export interface LetterTypeOption {
    id: number;
    nama: string;
    sla_jam: number;
}

export interface ApplicantProfile {
    nama: string;
    nik: string;
    no_hp: string | null;
}

export interface OwnRequestDetail {
    id: number;
    nomor: string;
    jenis_surat: {
        nama: string;
    };
    status: ServiceRequestStatus;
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
    can_cancel: boolean;
    timeline: TimelineEntry[];
}
