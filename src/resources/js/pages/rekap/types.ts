import type { ServiceRequestStatus } from '@/components/status-badge';

export type LatenessFilterValue = 'tepat_waktu' | 'terlambat';

export type ReportLateness = 'late' | 'on_time' | 'within_sla' | 'not_applicable';

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface ReportSummary {
    total: number;
    completed: number;
    processing: number;
    received: number;
    rejected: number;
    cancelled: number;
    active: number;
    late: number;
    near_late: number;
    on_time: number;
    completion_rate: number;
    on_time_rate: number;
    duration_count: number;
    avg_duration_hours: number;
    median_duration_hours: number;
    max_duration_hours: number;
    survey_count: number;
    avg_survey_score: number;
}

export interface ReportRow {
    id: number;
    nomor: string;
    desa?: string | null;
    nama_pemohon: string;
    jenis_surat: string;
    petugas: string | null;
    status: ServiceRequestStatus;
    diterima_at: string | null;
    selesai_at: string | null;
    due_at: string | null;
    duration_hours: number | null;
    lateness: ReportLateness;
    skor_kepuasan: number | null;
}

export interface ReportFilters {
    periode: string;
    start: string;
    end: string;
    q: string;
    jenis_surat_id: string;
    status: string;
    petugas_id: string;
    keterlambatan: string;
    desa_id?: string;
    [key: string]: string | undefined;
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

export interface OfficerFilterOption {
    id: number;
    name: string;
    is_active: boolean;
}

export function hasReportFilters(filters: ReportFilters): boolean {
    return (
        filters.q !== '' ||
        filters.periode !== 'month' ||
        filters.jenis_surat_id !== '' ||
        filters.status !== '' ||
        filters.petugas_id !== '' ||
        filters.keterlambatan !== '' ||
        (filters.desa_id ?? '') !== ''
    );
}
