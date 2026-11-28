import type { ServiceRequestStatus } from '@/components/status-badge';

export type ImportRowState = 'valid' | 'invalid' | 'duplicate';

export interface ImportRow {
    line: number;
    nama_pemohon: string;
    nik: string;
    kode_jenis_surat: string;
    jenis_surat: string | null;
    diterima_at: string | null;
    diterima_at_raw: string;
    status: ServiceRequestStatus | null;
    status_label: string | null;
    status_raw: string;
    state: ImportRowState;
    errors: string[];
}

export interface ImportPreview {
    file_name: string | null;
    total: number;
    valid: number;
    invalid: number;
    duplicate: number;
    rows: ImportRow[];
}

export interface ImportResult {
    imported: number;
    skipped: number;
    failed: number;
    total: number;
    failed_rows: ImportRow[];
    failed_rows_total: number;
    failure_report_url: string | null;
}

export interface LetterTypeCode {
    kode: string;
    nama: string;
}
