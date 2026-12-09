import type { RequestDocumentItem } from '@/components/request-documents-card';
import type { ServiceRequestStatus } from '@/components/status-badge';
import type { StatusTimelineEntry } from '@/components/status-timeline';
import type { RequestMessageItem } from '@/pages/permohonan-saya/types';
import type { ProfileDocumentItem, VerificationStatus, VillageDivision } from '@/types';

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
    bidang?: VillageDivision;
    bidang_label?: string;
    dokumen_persyaratan: string[];
}

export interface StaffRequestSummary {
    id: number;
    nomor: string;
    desa_nama?: string | null;
    nama_pemohon: string;
    nik: string;
    jenis_surat: string;
    bidang: VillageDivision | null;
    bidang_label: string | null;
    status: ServiceRequestStatus;
    verifikasi_umum_status: VerificationStatus;
    verifikasi_umum_label: string;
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
    bidang: string;
    desa_id: string;
    [key: string]: string;
}

export type TransitionTarget = ServiceRequestStatus;

export interface StaffRequestDetail {
    id: number;
    nomor: string;
    desa_nama?: string | null;
    jenis_surat: {
        nama: string;
        dokumen_persyaratan: string[];
        warna_pas_foto_label: string;
    };
    bidang: VillageDivision | null;
    bidang_label: string | null;
    status: ServiceRequestStatus;
    is_final: boolean;
    verifikasi_umum_status: VerificationStatus;
    verifikasi_umum_label: string;
    verifikasi_umum_catatan: string | null;
    diverifikasi_umum_oleh: string | null;
    diverifikasi_umum_at: string | null;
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
        alamat: string | null;
        npwp: string | null;
        pendidikan_terakhir: string | null;
    };
    profile_documents: ProfileDocumentItem[];
    petugas: string | null;
    can_update_status: boolean;
    can_verify_documents: boolean;
    can_send_message: boolean;
    valid_transitions: TransitionTarget[];
    documents: RequestDocumentItem[];
    messages: RequestMessageItem[];
    timeline: StatusTimelineEntry[];
}
