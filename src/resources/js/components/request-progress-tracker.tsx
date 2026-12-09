import { type ServiceRequestStatus } from '@/components/status-badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTimeWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { AlertCircle, CheckCircle2, Circle, Clock } from 'lucide-react';

interface RequestProgressTrackerProps {
    status: ServiceRequestStatus;
    bidangLabel: string | null;
    petugas: string | null;
    diterimaAt: string;
    diprosesAt: string | null;
    selesaiAt: string | null;
}

export function RequestProgressTracker({
    status,
    bidangLabel,
    petugas,
    diterimaAt,
    diprosesAt,
    selesaiAt,
}: RequestProgressTrackerProps) {
    const isRejectedOrCancelled = status === 'ditolak' || status === 'dibatalkan';

    const step2State: 'done' | 'active' | 'warning' | 'pending' =
        status === 'selesai'
            ? 'done'
            : status === 'perlu_revisi' || isRejectedOrCancelled
              ? 'warning'
              : 'active';

    const step3State: 'done' | 'active' | 'warning' | 'pending' =
        status === 'selesai' ? 'done' : isRejectedOrCancelled ? 'warning' : 'pending';

    const stages = [
        {
            number: 1,
            title: 'Permohonan masuk',
            subtitle: `Diterima ${formatDateTimeWib(diterimaAt)}`,
            state: 'done' as const,
        },
        {
            number: 2,
            title: bidangLabel ? `Proses ${bidangLabel}` : 'Proses Admin Bidang',
            subtitle:
                status === 'selesai'
                    ? petugas
                        ? `Ditangani oleh ${petugas}`
                        : 'Selesai diproses bidang'
                    : status === 'diproses'
                      ? petugas
                          ? `Sedang diproses oleh ${petugas}${diprosesAt ? ` · ${formatDateTimeWib(diprosesAt)}` : ''}`
                          : 'Sedang diproses bidang terkait'
                      : status === 'perlu_revisi'
                        ? 'Perlu revisi data/dokumen pemohon'
                        : isRejectedOrCancelled
                          ? `Dihentikan (${status === 'ditolak' ? 'Ditolak' : 'Dibatalkan'})`
                          : 'Menunggu pemeriksaan dan pemrosesan bidang terkait',
            state: step2State,
        },
        {
            number: 3,
            title: status === 'ditolak' ? 'Permohonan ditolak' : status === 'dibatalkan' ? 'Permohonan dibatalkan' : 'Surat selesai',
            subtitle:
                status === 'selesai'
                    ? selesaiAt
                        ? `Selesai pada ${formatDateTimeWib(selesaiAt)}`
                        : 'Surat siap diambil / selesai'
                    : isRejectedOrCancelled
                      ? 'Proses berakhir'
                      : 'Menunggu penyelesaian bidang',
            state: step3State,
        },
    ];

    return (
        <Card>
            <CardHeader>
                <CardTitle>Tahapan proses layanan</CardTitle>
                <CardDescription>Lacak sejauh mana permohonan Anda diproses dari pengajuan hingga selesai.</CardDescription>
            </CardHeader>
            <CardContent>
                <ol className="grid gap-4 sm:grid-cols-3">
                    {stages.map((stage) => {
                        const Icon =
                            stage.state === 'done'
                                ? CheckCircle2
                                : stage.state === 'warning'
                                  ? AlertCircle
                                  : stage.state === 'active'
                                    ? Clock
                                    : Circle;

                        return (
                            <li
                                key={stage.number}
                                className={cn(
                                    'rounded-md border p-3.5 transition-colors',
                                    stage.state === 'done' && 'border-selesai-dot/30 bg-selesai-bg/40',
                                    stage.state === 'active' && 'border-diproses-dot/40 bg-diproses-bg/50',
                                    stage.state === 'warning' && 'border-perlu-revisi-dot/40 bg-perlu-revisi-bg/50',
                                    stage.state === 'pending' && 'border-border bg-muted/30',
                                )}
                            >
                                <div className="flex items-center gap-2">
                                    <Icon
                                        className={cn(
                                            'size-4 shrink-0',
                                            stage.state === 'done' && 'text-selesai-fg',
                                            stage.state === 'active' && 'text-diproses-fg',
                                            stage.state === 'warning' && 'text-perlu-revisi-fg',
                                            stage.state === 'pending' && 'text-muted-foreground',
                                        )}
                                        aria-hidden="true"
                                    />
                                    <span className="text-muted-foreground text-xs font-medium tabular-nums">Tahap {stage.number}</span>
                                </div>
                                <p className="text-foreground mt-2 text-sm font-semibold">{stage.title}</p>
                                <p className="text-muted-foreground mt-1 text-xs leading-relaxed">{stage.subtitle}</p>
                            </li>
                        );
                    })}
                </ol>
            </CardContent>
        </Card>
    );
}
