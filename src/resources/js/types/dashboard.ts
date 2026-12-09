export type DashboardPeriod = 'today' | 'week' | 'month' | 'custom';

export type DashboardTrendMode = 'daily' | 'weekly' | 'monthly';

export type DashboardRequestStatus = 'diterima' | 'diproses' | 'perlu_revisi' | 'selesai' | 'ditolak' | 'dibatalkan';

export interface DashboardFilters {
    period: DashboardPeriod;
    start: string;
    end: string;
    desa_id?: string;
}

export interface DashboardDateLimits {
    start: string;
    end: string;
}

export interface DashboardSummary {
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

export interface DashboardTrendPoint {
    start: string;
    end: string;
    received: number;
    completed: number;
}

export interface DashboardTrends {
    daily: DashboardTrendPoint[];
    weekly: DashboardTrendPoint[];
    monthly: DashboardTrendPoint[];
}

export interface DashboardStatusSlice {
    status: DashboardRequestStatus;
    label: string;
    count: number;
}

export interface DashboardLetterType {
    letter_type_id: number;
    kode: string;
    nama: string;
    total: number;
    completed: number;
    late: number;
}

export interface DashboardOfficer {
    officer_id: number;
    name: string;
    role: string;
    role_label: string;
    handled: number;
    completed: number;
    late: number;
    avg_duration_hours: number;
}

export interface DashboardAttentionItem {
    id: number;
    nomor: string;
    nama_pemohon: string;
    jenis_surat: string;
    status: DashboardRequestStatus;
    status_label: string;
    due_at: string;
    petugas: string | null;
    late: boolean;
    near_late: boolean;
    hours_remaining: number;
}

export interface DashboardSurveyComment {
    id: number;
    komentar: string;
    skor_rata: number;
    created_at: string | null;
    nomor: string;
    nama_pemohon: string;
    jenis_surat: string;
}
