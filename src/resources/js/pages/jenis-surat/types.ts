export interface LetterType {
    id: number;
    kode: string;
    nama: string;
    sla_jam: number;
    dokumen_persyaratan: string[];
    is_active: boolean;
    permohonan_count: number;
}
