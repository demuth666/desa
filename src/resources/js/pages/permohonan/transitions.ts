import { AlertCircle, Ban, CircleCheck, Play, RotateCcw, XCircle, type LucideIcon } from 'lucide-react';
import { type TransitionTarget } from './types';

export interface TransitionConfig {
    label: string;
    title: string;
    description: string;
    submit: string;
    icon: LucideIcon;
    destructive: boolean;
    noteRequired: boolean;
}

export const transitionConfig: Record<TransitionTarget, TransitionConfig> = {
    diterima: {
        label: 'Kembalikan ke antrean diterima',
        title: 'Kembalikan ke status Diterima?',
        description: 'Permohonan akan dikembalikan ke status Diterima untuk diperiksa ulang.',
        submit: 'Ya, kembalikan',
        icon: RotateCcw,
        destructive: false,
        noteRequired: false,
    },
    diproses: {
        label: 'Mulai proses',
        title: 'Mulai proses permohonan?',
        description: 'Permohonan akan ditandai sedang diproses. Anda tercatat sebagai petugas penanggung jawab bila belum ada petugas lain.',
        submit: 'Ya, mulai proses',
        icon: Play,
        destructive: false,
        noteRequired: false,
    },
    perlu_revisi: {
        label: 'Minta revisi ke pemohon',
        title: 'Kirim permintaan revisi ke pemohon?',
        description: 'Tuliskan kesalahan nama, angka, atau dokumen yang harus diperbaiki oleh pemohon. Pesan akan muncul di halaman permohonan warga.',
        submit: 'Kirim permintaan revisi',
        icon: AlertCircle,
        destructive: false,
        noteRequired: true,
    },
    selesai: {
        label: 'Tandai selesai',
        title: 'Tandai permohonan selesai?',
        description: 'Pastikan surat sudah diserahkan atau siap diambil warga sebelum menandai permohonan selesai.',
        submit: 'Ya, tandai selesai',
        icon: CircleCheck,
        destructive: false,
        noteRequired: false,
    },
    ditolak: {
        label: 'Tolak permohonan',
        title: 'Tolak permohonan?',
        description: 'Tulis alasan penolakan agar warga tahu apa yang perlu diperbaiki. Status ini tidak bisa diubah lagi.',
        submit: 'Ya, tolak permohonan',
        icon: XCircle,
        destructive: true,
        noteRequired: true,
    },
    dibatalkan: {
        label: 'Batalkan permohonan',
        title: 'Batalkan permohonan?',
        description: 'Permohonan akan ditandai dibatalkan dan tidak bisa diproses lagi. Tindakan ini tidak bisa diurungkan.',
        submit: 'Ya, batalkan',
        icon: Ban,
        destructive: true,
        noteRequired: false,
    },
};
