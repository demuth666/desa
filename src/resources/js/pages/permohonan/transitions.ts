import { Ban, CircleCheck, Play, XCircle, type LucideIcon } from 'lucide-react';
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
    diproses: {
        label: 'Mulai proses',
        title: 'Mulai proses permohonan?',
        description: 'Permohonan akan ditandai sedang diproses. Anda tercatat sebagai petugas penanggung jawab bila belum ada petugas lain.',
        submit: 'Ya, mulai proses',
        icon: Play,
        destructive: false,
        noteRequired: false,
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
