import { statusDotClassName } from '@/components/status-badge';
import { Card } from '@/components/ui/card';
import { formatInteger, formatPercent } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DashboardStatusSlice } from '@/types/dashboard';

interface StatusCompositionProps {
    statuses: DashboardStatusSlice[];
    total: number;
    completed: number;
    onTimeRate: number;
}

export function StatusComposition({ statuses, total, completed, onTimeRate }: StatusCompositionProps) {
    const visibleStatuses = statuses.filter((status) => status.count > 0);

    return (
        <Card className="flex min-w-0 flex-col p-5">
            <div>
                <h2 className="font-sans text-lg leading-snug font-semibold">Komposisi status</h2>
                <p className="text-muted-foreground mt-1 text-sm">
                    <span className="text-foreground font-medium tabular-nums">{formatInteger(total)}</span> permohonan
                </p>
            </div>

            <div className="bg-muted mt-6 flex h-2.5 w-full gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
                {total > 0 &&
                    visibleStatuses.map((status) => (
                        <span
                            key={status.status}
                            className={cn('h-full', statusDotClassName(status.status))}
                            style={{ width: `${(status.count / total) * 100}%` }}
                        />
                    ))}
            </div>

            <ul className="mt-4 flex flex-1 flex-col">
                {statuses.map((status, index) => (
                    <li
                        key={status.status}
                        className={cn('flex items-center justify-between gap-3 py-2.5', index > 0 && 'border-border/70 border-t')}
                    >
                        <span className="text-secondary-foreground flex min-w-0 items-center gap-2 text-xs">
                            <span className={cn('size-1.5 shrink-0 rounded-full', statusDotClassName(status.status))} aria-hidden="true" />
                            <span className="truncate">{status.label}</span>
                        </span>
                        <span className="flex shrink-0 items-baseline gap-2 tabular-nums">
                            <span className="text-foreground text-xs font-medium">{formatInteger(status.count)}</span>
                            <span className="text-muted-foreground w-8 text-right text-[11px]">
                                {total > 0 ? Math.round((status.count / total) * 100) : 0}%
                            </span>
                        </span>
                    </li>
                ))}
            </ul>

            {completed > 0 && (
                <div className="mt-4">
                    <div className="flex items-baseline justify-between gap-3">
                        <span className="text-muted-foreground text-[11px]">Selesai tepat waktu</span>
                        <span className="text-foreground text-xs font-medium tabular-nums">{formatPercent(onTimeRate)}</span>
                    </div>
                    <div className="bg-muted mt-2 h-1.5 w-full overflow-hidden rounded-full">
                        <div className="bg-selesai-dot h-full rounded-full" style={{ width: `${onTimeRate}%` }} />
                    </div>
                </div>
            )}

            <p className="border-border/80 text-muted-foreground mt-4 border-t pt-4 text-[11px] leading-relaxed">
                Ditolak dan dibatalkan tidak dihitung dalam durasi dan keterlambatan.
            </p>
        </Card>
    );
}
