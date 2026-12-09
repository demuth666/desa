import type { RequestDocumentItem } from '@/components/request-documents-card';
import type { ServiceRequestStatus } from '@/components/status-badge';
import type { StatusTimelineEntry } from '@/components/status-timeline';
import type { PhotoBackground, ProfileDocumentItem, VerificationStatus, VillageDivision } from '@/types';

export interface TimelinePreviewEntry {
    status: ServiceRequestStatus;
    status_label: string;
    created_at: string | null;
}

export type TimelineEntry = StatusTimelineEntry;

export interface RequestMessageItem {
    id: number;
    pesan: string;
    tipe: string;
    tipe_label: string;
    sender_name: string;
    sender_role: string;
    is_staff: boolean;
    created_at: string | null;
}

export interface OwnRequestSummary {
    id: number;
    nomor: string;
    desa_nama?: string | null;
    jenis_surat: string;
    bidang: VillageDivision | null;
    bidang_label: string | null;
    status: ServiceRequestStatus;
    verifikasi_umum_status: VerificationStatus;
    verifikasi_umum_label: string;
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
    bidang: VillageDivision;
    bidang_label: string;
    warna_pas_foto: PhotoBackground;
    warna_pas_foto_label: string;
    dokumen_persyaratan: string[];
}

export interface ApplicantProfile {
    nama: string;
    desa_nama?: string | null;
    nik: string;
    nik_lengkap: string | null;
    no_hp: string | null;
    alamat: string | null;
    npwp: string | null;
    pendidikan_terakhir: string | null;
    documents: ProfileDocumentItem[];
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
    desa_nama?: string | null;
    jenis_surat: {
        nama: string;
    };
    bidang: VillageDivision | null;
    bidang_label: string | null;
    status: ServiceRequestStatus;
    verifikasi_umum_status: VerificationStatus;
    verifikasi_umum_label: string;
    verifikasi_umum_catatan: string | null;
    diverifikasi_umum_oleh: string | null;
    diverifikasi_umum_at: string | null;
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
        alamat: string | null;
    };
    petugas: string | null;
    can_cancel: boolean;
    can_resubmit: boolean;
    can_send_message: boolean;
    can_fill_survey: boolean;
    survey: SurveySummary | null;
    documents: RequestDocumentItem[];
    messages: RequestMessageItem[];
    timeline: TimelineEntry[];
}
