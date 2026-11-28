import { Card } from '@/components/ui/card';
import { formatInteger } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DashboardLetterType } from '@/types/dashboard';

interface LetterTypeListProps {
    types: DashboardLetterType[];
}

export function LetterTypeList({ types }: LetterTypeListProps) {
    const withRequests = types.filter((type) => type.total > 0);
    const max = Math.max(1, ...withRequests.map((type) => type.total));

    return (
        <Card className="flex min-w-0 flex-col p-5">
            <div>
                <h2 className="font-sans text-lg leading-snug font-semibold">Jenis surat</h2>
                <p className="text-muted-foreground mt-1 text-sm">Jumlah permohonan per jenis surat</p>
            </div>

            {withRequests.length === 0 ? (
                <p className="text-muted-foreground flex flex-1 items-center py-8 text-sm">Belum ada permohonan pada periode ini.</p>
            ) : (
                <ol className="mt-5 flex flex-1 flex-col gap-3">
                    {withRequests.map((type, index) => (
                        <li key={type.letter_type_id} className="min-w-0">
                            <div className="flex items-baseline justify-between gap-3">
                                <span className="text-secondary-foreground truncate text-sm" title={type.nama}>
                                    {type.nama}
                                </span>
                                <span
                                    className={cn('shrink-0 text-sm tabular-nums', index === 0 ? 'text-foreground font-medium' : 'text-muted-foreground')}
                                >
                                    {formatInteger(type.total)}
                                </span>
                            </div>
                            <div className="bg-muted mt-1.5 h-1.5 w-full overflow-hidden rounded-full">
                                <div
                                    className={cn('h-full rounded-full', index === 0 ? 'bg-accent' : 'bg-primary/25')}
                                    style={{ width: `${Math.max(4, (type.total / max) * 100)}%` }}
                                />
                            </div>
                        </li>
                    ))}
                </ol>
            )}

            <p className="border-border/80 text-muted-foreground mt-5 border-t pt-4 text-[11px] leading-relaxed">
                Diurutkan dari jumlah permohonan terbanyak.
            </p>
        </Card>
    );
}
