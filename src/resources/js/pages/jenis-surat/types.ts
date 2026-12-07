import { type PhotoBackground, type VillageDivision } from '@/types';

export interface LetterType {
    id: number;
    kode: string;
    nama: string;
    sla_jam: number;
    bidang: VillageDivision;
    bidang_label: string;
    warna_pas_foto: PhotoBackground;
    warna_pas_foto_label: string;
    dokumen_persyaratan: string[];
    is_active: boolean;
    permohonan_count: number;
}
