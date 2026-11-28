import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { formatDecimal, formatInteger } from '@/lib/format';
import type { DashboardOfficer } from '@/types/dashboard';

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0] ?? '')
        .join('')
        .toUpperCase();
}

function duration(value: number): string {
    return value > 0 ? `${formatDecimal(value)} jam` : '—';
}

interface OfficerTableProps {
    officers: DashboardOfficer[];
    completed: number;
}

export function OfficerTable({ officers, completed }: OfficerTableProps) {
    return (
        <section className="min-w-0 space-y-3" aria-labelledby="officer-title">
            <div className="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="officer-title" className="font-sans text-lg leading-snug font-semibold">
                        Kinerja petugas
                    </h2>
                    <p className="text-muted-foreground mt-1 text-sm">
                        <span className="text-foreground font-medium tabular-nums">{formatInteger(completed)}</span> permohonan selesai ·{' '}
                        <span className="text-foreground font-medium tabular-nums">{officers.length}</span> petugas
                    </p>
                </div>
                <p className="text-muted-foreground text-[11px]">Durasi dihitung dari diterima sampai selesai.</p>
            </div>

            {officers.length === 0 ? (
                <div className="border-border bg-card shadow-soft rounded-lg border px-6 py-10 text-center">
                    <p className="text-muted-foreground text-sm">Belum ada petugas yang menangani permohonan pada periode ini.</p>
                </div>
            ) : (
                <>
                    <div className="hidden lg:block">
                        <Table className="min-w-[560px]">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Petugas</TableHead>
                                    <TableHead className="text-right">Ditangani</TableHead>
                                    <TableHead className="text-right">Rata-rata durasi</TableHead>
                                    <TableHead className="text-right">Terlambat</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {officers.map((officer) => (
                                    <TableRow key={officer.officer_id}>
                                        <TableCell className="py-3">
                                            <div className="flex items-center gap-3">
                                                <span className="bg-primary-soft text-primary flex size-9 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold">
                                                    {initials(officer.name)}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-medium">{officer.name}</p>
                                                    <p className="text-muted-foreground mt-0.5 text-xs">{officer.role_label}</p>
                                                </div>
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right text-sm tabular-nums">{formatInteger(officer.handled)}</TableCell>
                                        <TableCell className="text-right text-sm tabular-nums">{duration(officer.avg_duration_hours)}</TableCell>
                                        <TableCell
                                            className={`text-right text-sm tabular-nums ${officer.late > 0 ? 'text-terlambat-fg font-medium' : 'text-muted-foreground'}`}
                                        >
                                            {formatInteger(officer.late)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>

                    <ul className="grid gap-3 lg:hidden">
                        {officers.map((officer) => (
                            <li key={officer.officer_id} className="border-border bg-card shadow-soft rounded-lg border p-4">
                                <div className="flex items-center gap-3">
                                    <span className="bg-primary-soft text-primary flex size-9 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold">
                                        {initials(officer.name)}
                                    </span>
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">{officer.name}</p>
                                        <p className="text-muted-foreground mt-0.5 text-xs">{officer.role_label}</p>
                                    </div>
                                </div>

                                <dl className="mt-4 grid grid-cols-3 gap-2">
                                    <div>
                                        <dt className="text-muted-foreground text-[11px]">Ditangani</dt>
                                        <dd className="mt-1 text-sm font-medium tabular-nums">{formatInteger(officer.handled)}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-[11px]">Rata-rata</dt>
                                        <dd className="mt-1 text-sm font-medium tabular-nums">{duration(officer.avg_duration_hours)}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground text-[11px]">Terlambat</dt>
                                        <dd className={`mt-1 text-sm font-medium tabular-nums ${officer.late > 0 ? 'text-terlambat-fg' : ''}`}>
                                            {formatInteger(officer.late)}
                                        </dd>
                                    </div>
                                </dl>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </section>
    );
}
