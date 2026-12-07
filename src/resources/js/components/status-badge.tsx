import { cn } from '@/lib/utils';

export type ServiceRequestStatus = 'diterima' | 'diproses' | 'perlu_revisi' | 'selesai' | 'ditolak' | 'dibatalkan';

export type ServiceRequestStatusBadge = ServiceRequestStatus | 'terlambat' | 'hampir_terlambat';

const statusStyles: Record<ServiceRequestStatusBadge, { badge: string; dot: string }> = {
    diterima: {
        badge: 'bg-diterima-bg text-diterima-fg',
        dot: 'bg-diterima-dot',
    },
    diproses: {
        badge: 'bg-diproses-bg text-diproses-fg',
        dot: 'bg-diproses-dot',
    },
    perlu_revisi: {
        badge: 'bg-perlu-revisi-bg text-perlu-revisi-fg',
        dot: 'bg-perlu-revisi-dot',
    },
    selesai: {
        badge: 'bg-selesai-bg text-selesai-fg',
        dot: 'bg-selesai-dot',
    },
    ditolak: {
        badge: 'bg-ditolak-bg text-ditolak-fg',
        dot: 'bg-ditolak-dot',
    },
    dibatalkan: {
        badge: 'bg-dibatalkan-bg text-dibatalkan-fg',
        dot: 'bg-dibatalkan-dot',
    },
    terlambat: {
        badge: 'bg-terlambat-bg text-terlambat-fg',
        dot: 'bg-terlambat-dot',
    },
    hampir_terlambat: {
        badge: 'bg-hampir-terlambat-bg text-hampir-terlambat-fg',
        dot: 'bg-hampir-terlambat-dot',
    },
};

export function statusDotClassName(status: ServiceRequestStatusBadge): string {
    return statusStyles[status].dot;
}

const statusLabels: Record<ServiceRequestStatusBadge, string> = {
    diterima: 'Diterima',
    diproses: 'Diproses',
    perlu_revisi: 'Perlu Revisi',
    selesai: 'Selesai',
    ditolak: 'Ditolak',
    dibatalkan: 'Dibatalkan',
    terlambat: 'Terlambat',
    hampir_terlambat: 'Hampir terlambat',
};

interface StatusBadgeProps {
    status: ServiceRequestStatusBadge;
    className?: string;
}

export function StatusBadge({ status, className }: StatusBadgeProps) {
    const style = statusStyles[status];

    return (
        <span
            className={cn('inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium whitespace-nowrap', style.badge, className)}
        >
            <span className={cn('size-1.5 rounded-full', style.dot)} aria-hidden="true" />
            {statusLabels[status]}
        </span>
    );
}
