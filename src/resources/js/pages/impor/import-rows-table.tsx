import { StatusBadge } from '@/components/status-badge';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { formatShortDateTimeWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { CircleAlert } from 'lucide-react';
import { type ImportRow, type ImportRowState } from './types';

const stateStyles: Record<ImportRowState, { badge: string; dot: string; label: string }> = {
    valid: {
        badge: 'bg-selesai-bg text-selesai-fg',
        dot: 'bg-selesai-dot',
        label: 'Siap diimpor',
    },
    invalid: {
        badge: 'bg-terlambat-bg text-terlambat-fg',
        dot: 'bg-terlambat-dot',
        label: 'Perlu diperbaiki',
    },
    duplicate: {
        badge: 'bg-hampir-terlambat-bg text-hampir-terlambat-fg',
        dot: 'bg-hampir-terlambat-dot',
        label: 'Duplikat',
    },
};

export function ImportStateBadge({ state }: { state: ImportRowState }) {
    const style = stateStyles[state];

    return (
        <span className={cn('inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium whitespace-nowrap', style.badge)}>
            <span className={cn('size-1.5 rounded-full', style.dot)} aria-hidden="true" />
            {style.label}
        </span>
    );
}

function RowStatus({ row }: { row: ImportRow }) {
    if (row.status) {
        return <StatusBadge status={row.status} />;
    }

    if (row.status_raw) {
        return (
            <span
                className={cn(
                    'inline-flex h-6 items-center rounded-full border px-2.5 text-xs font-medium',
                    row.state === 'invalid' ? 'border-destructive/30 text-destructive' : 'border-border text-muted-foreground',
                )}
            >
                {row.status_raw}
            </span>
        );
    }

    return <span className="text-muted-foreground">—</span>;
}

function RowType({ row }: { row: ImportRow }) {
    if (row.jenis_surat) {
        return (
            <span className="inline-flex flex-col">
                <span>{row.jenis_surat}</span>
                <span className="text-muted-foreground text-xs tabular-nums">{row.kode_jenis_surat}</span>
            </span>
        );
    }

    if (row.kode_jenis_surat) {
        return <span className="text-destructive text-sm">{row.kode_jenis_surat}</span>;
    }

    return <span className="text-muted-foreground">—</span>;
}

function RowDate({ row }: { row: ImportRow }) {
    if (row.diterima_at) {
        return <span className="tabular-nums">{formatShortDateTimeWib(row.diterima_at)}</span>;
    }

    if (row.diterima_at_raw) {
        return (
            <span className={cn('tabular-nums', row.state === 'invalid' ? 'text-destructive' : 'text-muted-foreground')}>{row.diterima_at_raw}</span>
        );
    }

    return <span className="text-muted-foreground">—</span>;
}

function ImportErrors({ row }: { row: ImportRow }) {
    if (row.errors.length === 0) {
        return null;
    }

    return (
        <ul className="space-y-1">
            {row.errors.map((error, index) => (
                <li key={`${row.line}-${index}`} className="flex gap-1.5 text-xs leading-relaxed">
                    <CircleAlert
                        className={cn('mt-0.5 size-3.5 shrink-0', row.state === 'invalid' ? 'text-terlambat-fg' : 'text-hampir-terlambat-fg')}
                        aria-hidden="true"
                    />
                    <span>{error}</span>
                </li>
            ))}
        </ul>
    );
}

interface ImportRowsTableProps {
    rows: ImportRow[];
}

export function ImportRowsTable({ rows }: ImportRowsTableProps) {
    return (
        <>
            <div className="hidden lg:block">
                <Table className="min-w-[960px]">
                    <TableHeader>
                        <TableRow>
                            <TableHead className="w-16">Baris</TableHead>
                            <TableHead>Pemohon</TableHead>
                            <TableHead>NIK</TableHead>
                            <TableHead>Jenis surat</TableHead>
                            <TableHead>Diterima</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead className="w-[18rem]">Hasil</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {rows.map((row) => (
                            <TableRow key={row.line}>
                                <TableCell className="text-muted-foreground tabular-nums">{row.line}</TableCell>
                                <TableCell className="font-medium">{row.nama_pemohon || '—'}</TableCell>
                                <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">{row.nik || '—'}</TableCell>
                                <TableCell>
                                    <RowType row={row} />
                                </TableCell>
                                <TableCell className="text-muted-foreground whitespace-nowrap">
                                    <RowDate row={row} />
                                </TableCell>
                                <TableCell>
                                    <RowStatus row={row} />
                                </TableCell>
                                <TableCell>
                                    <div className="flex flex-col items-start gap-2">
                                        <ImportStateBadge state={row.state} />
                                        <ImportErrors row={row} />
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>

            <ul className="grid gap-3 lg:hidden">
                {rows.map((row) => (
                    <li key={row.line}>
                        <Card className="p-5">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="text-muted-foreground text-xs font-medium tabular-nums">Baris {row.line}</p>
                                    <h3 className="mt-1 leading-snug font-semibold">{row.nama_pemohon || 'Nama belum diisi'}</h3>
                                    <div className="mt-1 text-sm">
                                        <RowType row={row} />
                                    </div>
                                </div>
                                <ImportStateBadge state={row.state} />
                            </div>

                            <dl className="border-border mt-4 grid grid-cols-2 gap-3 border-t pt-4 text-sm">
                                <div>
                                    <dt className="text-muted-foreground text-xs">NIK</dt>
                                    <dd className="mt-0.5 font-medium tabular-nums">{row.nik || '—'}</dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground text-xs">Status</dt>
                                    <dd className="mt-1">
                                        <RowStatus row={row} />
                                    </dd>
                                </div>
                                <div className="col-span-2">
                                    <dt className="text-muted-foreground text-xs">Diterima</dt>
                                    <dd className="mt-0.5 font-medium">
                                        <RowDate row={row} />
                                    </dd>
                                </div>
                            </dl>

                            {row.errors.length > 0 && (
                                <div className="border-border mt-4 border-t pt-4">
                                    <p className="text-muted-foreground mb-2 text-xs font-medium">Catatan pemeriksaan</p>
                                    <ImportErrors row={row} />
                                </div>
                            )}
                        </Card>
                    </li>
                ))}
            </ul>
        </>
    );
}
