import { StatusBadge } from '@/components/status-badge';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { formatShortDateTimeWib } from '@/lib/date';
import { formatRemainingHours } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DashboardAttentionItem } from '@/types/dashboard';
import { Link } from '@inertiajs/react';
import { ArrowRight, CircleCheck } from 'lucide-react';

interface LateTableProps {
    items: DashboardAttentionItem[];
    lateCount: number;
    nearLateCount: number;
}

function remainingLabel(item: DashboardAttentionItem): string {
    return `${item.late ? 'Lewat' : 'Sisa'} ${formatRemainingHours(Math.abs(item.hours_remaining))}`;
}

export function LateTable({ items, lateCount, nearLateCount }: LateTableProps) {
    const hidden = Math.max(0, lateCount + nearLateCount - items.length);

    return (
        <section className="min-w-0 space-y-3" aria-labelledby="late-title">
            <div className="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="late-title" className="font-sans text-lg leading-snug font-semibold">
                        Terlambat dan hampir terlambat
                    </h2>
                    <p className="text-muted-foreground mt-1 text-sm">
                        <span className="text-foreground font-medium tabular-nums">{lateCount}</span> terlambat ·{' '}
                        <span className="text-foreground font-medium tabular-nums">{nearLateCount}</span> hampir lewat batas, diurutkan paling
                        mendesak
                    </p>
                </div>
                <Link
                    href={route('permohonan.index')}
                    className="text-primary focus-visible:ring-ring/25 hover:text-primary-hover inline-flex min-h-11 items-center gap-1.5 self-start rounded-[6px] text-sm font-medium transition-colors duration-150 ease-out focus-visible:ring-[3px] focus-visible:outline-hidden sm:self-auto"
                >
                    Buka daftar permohonan
                    <ArrowRight className="size-4" aria-hidden="true" />
                </Link>
            </div>

            {items.length === 0 ? (
                <Card className="flex flex-col items-center justify-center gap-3 px-6 py-10 text-center">
                    <CircleCheck className="text-selesai-dot size-4" aria-hidden="true" />
                    <p className="text-muted-foreground text-sm">Tidak ada permohonan yang lewat atau hampir lewat batas waktu.</p>
                </Card>
            ) : (
                <>
                    <div className="hidden lg:block">
                        <Table className="min-w-[860px]">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Permohonan</TableHead>
                                    <TableHead>Jenis surat</TableHead>
                                    <TableHead>Petugas</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Batas waktu</TableHead>
                                    <TableHead className="text-right">Keterlambatan</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.map((item) => (
                                    <TableRow key={item.id} className={cn(item.late && 'bg-terlambat-bg/40 hover:bg-terlambat-bg/60')}>
                                        <TableCell className="py-3">
                                            <p className="text-sm font-medium">{item.nama_pemohon}</p>
                                            <p className="text-muted-foreground mt-0.5 text-xs tabular-nums">{item.nomor}</p>
                                        </TableCell>
                                        <TableCell className="text-secondary-foreground text-sm">{item.jenis_surat}</TableCell>
                                        <TableCell className="text-secondary-foreground text-sm">{item.petugas ?? 'Belum diambil'}</TableCell>
                                        <TableCell>
                                            <StatusBadge status={item.status} />
                                        </TableCell>
                                        <TableCell className="text-secondary-foreground text-sm tabular-nums">
                                            {formatShortDateTimeWib(item.due_at)}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <StatusBadge status={item.late ? 'terlambat' : 'hampir_terlambat'} />
                                            <p
                                                className={cn(
                                                    'mt-1 text-[11px] font-medium tabular-nums',
                                                    item.late ? 'text-terlambat-fg' : 'text-hampir-terlambat-fg',
                                                )}
                                            >
                                                {remainingLabel(item)}
                                            </p>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>

                    <ul className="grid gap-3 lg:hidden">
                        {items.map((item) => (
                            <li
                                key={item.id}
                                className={cn(
                                    'border-border bg-card shadow-soft rounded-lg border p-4',
                                    item.late && 'border-terlambat-dot/30 bg-terlambat-bg/30',
                                )}
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">{item.nama_pemohon}</p>
                                        <p className="text-muted-foreground mt-0.5 text-xs tabular-nums">{item.nomor}</p>
                                    </div>
                                    <StatusBadge status={item.late ? 'terlambat' : 'hampir_terlambat'} className="shrink-0" />
                                </div>

                                <p className="text-secondary-foreground mt-3 text-sm">
                                    {item.jenis_surat} · {item.petugas ?? 'Belum diambil'}
                                </p>

                                <dl className="border-border/80 mt-3 grid grid-cols-3 gap-2 border-t pt-3">
                                    <div>
                                        <dt className="text-muted-foreground text-[11px]">Status</dt>
                                        <dd className="mt-1">
                                            <StatusBadge status={item.status} />
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-[11px]">Batas waktu</dt>
                                        <dd className="mt-1 text-xs font-medium tabular-nums">{formatShortDateTimeWib(item.due_at)}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-[11px]">Sisa waktu</dt>
                                        <dd
                                            className={cn(
                                                'mt-1 text-xs font-medium tabular-nums',
                                                item.late ? 'text-terlambat-fg' : 'text-hampir-terlambat-fg',
                                            )}
                                        >
                                            {remainingLabel(item)}
                                        </dd>
                                    </div>
                                </dl>
                            </li>
                        ))}
                    </ul>

                    {hidden > 0 && (
                        <p className="text-muted-foreground text-[11px]">
                            {hidden} permohonan lain juga menunggu. Buka daftar permohonan untuk melihat semuanya.
                        </p>
                    )}
                </>
            )}
        </section>
    );
}
