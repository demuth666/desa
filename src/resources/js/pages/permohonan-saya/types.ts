import type { RequestDocumentItem } from '@/components/request-documents-card';
import type { ServiceRequestStatus } from '@/components/status-badge';
import type { StatusTimelineEntry } from '@/components/status-timeline';

export interface TimelinePreviewEntry {
    status: ServiceRequestStatus;
    status_label: string;
    created_at: string | null;
}

export type TimelineEntry = StatusTimelineEntry;

export interface OwnRequestSummary {
    id: number;
    nomor: string;
    jenis_surat: string;
    status: ServiceRequestStatus;
    keterangan: string | null;
    diterima_at: string;
    due_at: string;
    can_fill_survey: boolean;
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
    dokumen_persyaratan: string[];
}

export interface ApplicantProfile {
    nama: string;
    nik: string;
    no_hp: string | null;
}

export interface SurveySummary {
    rating_kecepatan: number;
    rating_keramahan: number;
    rating_kejelasan: number;
    skor_rata: number;
    komentar: string | null;
    created_at: string | null;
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
    can_fill_survey: boolean;
    survey: SurveySummary | null;
    documents: RequestDocumentItem[];
    timeline: TimelineEntry[];
}
