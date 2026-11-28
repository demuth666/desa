import { EmptyState } from '@/components/empty-state';
import { statusDotClassName, type ServiceRequestStatus } from '@/components/status-badge';
import { formatDateTimeWib, formatRelativeWib } from '@/lib/date';
import { cn } from '@/lib/utils';

export interface StatusTimelineEntry {
    id: number;
    status: ServiceRequestStatus;
    status_label: string;
    created_at: string | null;
    actor: string | null;
    catatan: string | null;
}

interface StatusTimelineProps {
    entries: StatusTimelineEntry[];
}

export function StatusTimeline({ entries }: StatusTimelineProps) {
    if (entries.length === 0) {
        return <EmptyState title="Belum ada catatan status" description="Perubahan status permohonan akan muncul di sini." className="px-2 py-8" />;
    }

    return (
        <div className="relative">
            <span className="bg-border absolute top-2 bottom-2 left-[7px] w-px" aria-hidden="true" />
            <ol className="relative space-y-6">
                {entries.map((entry) => (
                    <li key={entry.id} className="relative pl-7">
                        <span
                            className={cn('ring-card absolute top-1.5 left-0 size-3.5 rounded-full ring-4', statusDotClassName(entry.status))}
                            aria-hidden="true"
                        />
                        <p className="text-sm font-medium">{entry.status_label}</p>
                        <p className="text-muted-foreground mt-0.5 text-xs tabular-nums">{formatDateTimeWib(entry.created_at)}</p>
                        <p className="text-muted-foreground mt-0.5 text-xs">
                            {formatRelativeWib(entry.created_at)}
                            {entry.actor ? ` · Oleh ${entry.actor}` : ''}
                        </p>
                        {entry.catatan && <p className="bg-muted/60 mt-2 rounded-md p-3 text-sm leading-relaxed">{entry.catatan}</p>}
                    </li>
                ))}
            </ol>
        </div>
    );
}
