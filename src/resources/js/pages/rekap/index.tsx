import { KpiCard } from '@/components/dashboard/kpi-card';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDecimal, formatInteger, formatPercent } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type VillageOption } from '@/types';
import { Head } from '@inertiajs/react';
import { Download, MessageSquare, RotateCcw } from 'lucide-react';
import { ReportFilterBar, resetReportFilters } from './report-filters';
import {
    type FilterOption,
    type LatenessFilterValue,
    type LetterTypeFilterOption,
    type OfficerFilterOption,
    type Paginated,
    type ReportFilters,
    type ReportLateness,
    type ReportRow,
    type ReportSummary,
    hasReportFilters,
} from './types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Rekap', href: '/rekap' }];

const reportDateFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

const reportTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

function formatReportDate(value: string | null): string {
    return value ? reportDateFormatter.format(new Date(value)) : '—';
}

function formatReportTime(value: string | null): string {
    return value ? reportTimeFormatter.format(new Date(value)) : '—';
}

interface RekapIndexProps {
    requests: Paginated<ReportRow>;
    summary: ReportSummary;
    periodLabel: string;
    canFilterVillage?: boolean;
    villages?: VillageOption[];
    filters: ReportFilters;
    letterTypes: LetterTypeFilterOption[];
    statuses: FilterOption[];
    officers: OfficerFilterOption[];
    latenessOptions: FilterOption<LatenessFilterValue>[];
}

export default function RekapIndex({
    requests,
    summary,
    periodLabel,
    canFilterVillage = false,
    villages = [],
    filters,
    letterTypes,
    statuses,
    officers,
    latenessOptions,
}: RekapIndexProps) {
    const hasFilters = hasReportFilters(filters);
    const exportParams = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== undefined && value !== ''));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Rekap laporan" />

            <div className="flex min-w-0 flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Rekap laporan"
                    description={`Permohonan yang diterima pada ${periodLabel}. Ringkasan dan tabel memakai filter yang sama.`}
                    actions={
                        <Button asChild variant="secondary" className="w-full sm:w-auto">
                            <a href={route('rekap.export', exportParams)}>
                                <Download className="size-4" aria-hidden="true" />
                                Ekspor Excel (.xlsx)
                            </a>
                        </Button>
                    }
                />

                <ReportFilterBar
                    filters={filters}
                    canFilterVillage={canFilterVillage}
                    villages={villages}
                    letterTypes={letterTypes}
                    statuses={statuses}
                    officers={officers}
                    latenessOptions={latenessOptions}
                />

                <section aria-labelledby="report-summary-title" className="space-y-3">
                    <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 id="report-summary-title" className="font-sans text-lg leading-snug font-semibold">
                            Ringkasan periode
                        </h2>
                        <p className="text-muted-foreground text-sm">
                            <span className="text-foreground font-medium tabular-nums">{formatInteger(summary.total)}</span> permohonan pada filter
                            aktif
                        </p>
                    </div>

                    <div className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                        <KpiCard
                            label="Total permohonan"
                            value={formatInteger(summary.total)}
                            meta={summary.total === 0 ? 'Tidak ada pada filter ini' : `${formatInteger(summary.active)} masih berjalan`}
                        />
                        <KpiCard
                            label="Selesai"
                            value={formatInteger(summary.completed)}
                            meta={summary.total === 0 ? 'Belum ada permohonan' : `${formatPercent(summary.completion_rate)} tingkat penyelesaian`}
                        />
                        <KpiCard
                            label="Diproses"
                            value={formatInteger(summary.processing)}
                            meta={`${formatInteger(summary.received)} belum diambil`}
                        />
                        <KpiCard
                            label="Terlambat"
                            value={formatInteger(summary.late)}
                            meta={summary.late === 0 ? 'Tidak ada yang lewat batas' : `${formatInteger(summary.near_late)} hampir lewat batas`}
                            tone={summary.late > 0 ? 'late' : 'default'}
                        />
                        <KpiCard
                            label="Rata-rata durasi"
                            value={summary.duration_count === 0 ? '—' : formatDecimal(summary.avg_duration_hours)}
                            suffix={summary.duration_count === 0 ? undefined : 'jam'}
                            meta={
                                summary.duration_count === 0
                                    ? 'Belum ada permohonan selesai'
                                    : `Median ${formatDecimal(summary.median_duration_hours)} jam · maks ${formatDecimal(summary.max_duration_hours)} jam`
                            }
                        />
                        <KpiCard
                            label="Ketepatan waktu"
                            value={summary.completed === 0 ? '—' : formatPercent(summary.on_time_rate)}
                            meta={
                                summary.completed === 0
                                    ? 'Belum ada permohonan selesai'
                                    : `${formatInteger(summary.on_time)} dari ${formatInteger(summary.completed)} selesai tepat waktu`
                            }
                        />
                    </div>

                    <Card className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:gap-8">
                        <div className="flex min-w-0 items-start gap-3">
                            <span className="bg-primary-soft text-accent-ink flex size-10 shrink-0 items-center justify-center rounded-full">
                                <MessageSquare className="size-[18px]" strokeWidth={1.5} aria-hidden="true" />
                            </span>
                            <div className="min-w-0">
                                <h3 className="font-sans text-lg leading-snug font-semibold">Kepuasan warga</h3>
                                <p className="text-muted-foreground mt-1 max-w-xl text-sm leading-relaxed">
                                    {summary.survey_count === 0
                                        ? 'Belum ada survei yang diisi untuk permohonan pada filter ini.'
                                        : `Rata-rata penilaian dari ${formatInteger(summary.survey_count)} survei warga pada filter ini.`}
                                </p>
                            </div>
                        </div>

                        <dl className="flex shrink-0 items-end gap-8">
                            <div>
                                <dt className="text-muted-foreground text-xs">Rata-rata skor</dt>
                                <dd className="font-display text-accent-ink mt-1 text-[2rem] leading-none font-medium tracking-[-0.015em] tabular-nums">
                                    {summary.survey_count === 0 ? '—' : formatDecimal(summary.avg_survey_score, 2)}
                                    {summary.survey_count > 0 && (
                                        <span className="text-muted-foreground ml-1.5 font-sans text-sm leading-none font-normal">dari 5</span>
                                    )}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground text-xs">Survei terisi</dt>
                                <dd className="mt-1 text-xl leading-none font-medium tabular-nums">{formatInteger(summary.survey_count)}</dd>
                            </div>
                        </dl>
                    </Card>
                </section>

                <section aria-labelledby="report-table-title" className="space-y-4">
                    <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 id="report-table-title" className="font-sans text-lg leading-snug font-semibold">
                            Daftar permohonan
                        </h2>
                        <p className="text-muted-foreground text-sm">
                            <span className="text-foreground font-medium tabular-nums">{formatInteger(requests.total)}</span> permohonan
                        </p>
                    </div>

                    {requests.data.length === 0 ? (
                        <Card>
                            <EmptyState
                                title={hasFilters ? 'Tidak ada permohonan yang cocok' : 'Belum ada permohonan pada periode ini'}
                                description={
                                    hasFilters
                                        ? 'Coba longgarkan filter atau ubah kata kunci untuk menemukan permohonan lain.'
                                        : 'Pilih periode lain atau catat permohonan baru agar rekap mulai terisi.'
                                }
                                action={
                                    hasFilters ? (
                                        <Button variant="outline" onClick={resetReportFilters}>
                                            <RotateCcw className="size-4" aria-hidden="true" />
                                            Atur ulang filter
                                        </Button>
                                    ) : undefined
                                }
                            />
                        </Card>
                    ) : (
                        <>
                            <div className="hidden lg:block">
                                <Table className="min-w-[1240px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Nomor</TableHead>
                                            <TableHead>Diterima</TableHead>
                                            <TableHead>Pemohon</TableHead>
                                            <TableHead>Jenis surat</TableHead>
                                            <TableHead>Petugas</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Selesai</TableHead>
                                            <TableHead className="text-right">Durasi</TableHead>
                                            <TableHead>Batas waktu</TableHead>
                                            <TableHead>Keterlambatan</TableHead>
                                            <TableHead className="text-right">Skor kepuasan</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {requests.data.map((request) => (
                                            <TableRow key={request.id}>
                                                <TableCell className="font-medium whitespace-nowrap tabular-nums">{request.nomor}</TableCell>
                                                <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">
                                                    <DateTimeCell value={request.diterima_at} />
                                                </TableCell>
                                                <TableCell className="font-medium">{request.nama_pemohon}</TableCell>
                                                <TableCell>{request.jenis_surat}</TableCell>
                                                <TableCell className={cn('whitespace-nowrap', request.petugas ? '' : 'text-muted-foreground')}>
                                                    {request.petugas ?? 'Belum diambil'}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge status={request.status} />
                                                </TableCell>
                                                <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">
                                                    <DateTimeCell value={request.selesai_at} />
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap tabular-nums">
                                                    {request.duration_hours === null ? '—' : `${formatDecimal(request.duration_hours)} jam`}
                                                </TableCell>
                                                <TableCell className="text-muted-foreground whitespace-nowrap tabular-nums">
                                                    <DateTimeCell value={request.due_at} />
                                                </TableCell>
                                                <TableCell>
                                                    <LatenessBadge lateness={request.lateness} />
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap tabular-nums">
                                                    <SurveyScore value={request.skor_kepuasan} />
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>

                            <ul className="grid gap-3 lg:hidden">
                                {requests.data.map((request) => (
                                    <li key={request.id}>
                                        <Card className="p-5">
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div className="min-w-0">
                                                    <p className="text-muted-foreground text-xs font-medium tabular-nums">{request.nomor}</p>
                                                    <h3 className="mt-1 leading-snug font-semibold">{request.nama_pemohon}</h3>
                                                    <p className="text-muted-foreground mt-0.5 text-xs">{request.jenis_surat}</p>
                                                </div>
                                                <StatusBadge status={request.status} />
                                            </div>

                                            <dl className="border-border mt-4 grid grid-cols-2 gap-3 border-t pt-4 text-sm">
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Petugas</dt>
                                                    <dd className={cn('mt-0.5 font-medium', request.petugas ? '' : 'text-muted-foreground')}>
                                                        {request.petugas ?? 'Belum diambil'}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Durasi</dt>
                                                    <dd className="mt-0.5 font-medium tabular-nums">
                                                        {request.duration_hours === null ? '—' : `${formatDecimal(request.duration_hours)} jam`}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Diterima</dt>
                                                    <dd className="mt-0.5 font-medium tabular-nums">
                                                        <DateTimeCell value={request.diterima_at} />
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Selesai</dt>
                                                    <dd className="mt-0.5 font-medium tabular-nums">
                                                        <DateTimeCell value={request.selesai_at} />
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Batas waktu</dt>
                                                    <dd className="mt-0.5 font-medium tabular-nums">
                                                        <DateTimeCell value={request.due_at} />
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Keterlambatan</dt>
                                                    <dd className="mt-1">
                                                        <LatenessBadge lateness={request.lateness} />
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Skor kepuasan</dt>
                                                    <dd className="text-foreground mt-0.5 font-medium tabular-nums">
                                                        <SurveyScore value={request.skor_kepuasan} />
                                                    </dd>
                                                </div>
                                            </dl>
                                        </Card>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}

                    <Pagination
                        currentPage={requests.current_page}
                        lastPage={requests.last_page}
                        from={requests.from}
                        to={requests.to}
                        total={requests.total}
                        prevPageUrl={requests.prev_page_url}
                        nextPageUrl={requests.next_page_url}
                        itemLabel="permohonan"
                    />

                    <p className="text-muted-foreground text-center text-[11px]">
                        Durasi dihitung dari waktu diterima sampai selesai · semua tanggal dalam WIB
                    </p>
                </section>
            </div>
        </AppLayout>
    );
}

function DateTimeCell({ value }: { value: string | null }) {
    if (!value) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <span className="inline-flex flex-col">
            <span>{formatReportDate(value)}</span>
            <span className="text-muted-foreground text-xs">{formatReportTime(value)} WIB</span>
        </span>
    );
}

function SurveyScore({ value }: { value: number | null }) {
    if (value === null) {
        return (
            <span className="text-muted-foreground" title="Belum ada survei">
                —
            </span>
        );
    }

    return (
        <span>
            {formatDecimal(value, 2)}
            <span className="text-muted-foreground font-normal"> / 5</span>
        </span>
    );
}

const latenessStyles: Record<Exclude<ReportLateness, 'not_applicable'>, { badge: string; dot: string; label: string }> = {
    late: {
        badge: 'bg-terlambat-bg text-terlambat-fg',
        dot: 'bg-terlambat-dot',
        label: 'Terlambat',
    },
    on_time: {
        badge: 'bg-selesai-bg text-selesai-fg',
        dot: 'bg-selesai-dot',
        label: 'Tepat waktu',
    },
    within_sla: {
        badge: 'bg-muted text-muted-foreground',
        dot: 'bg-diterima-dot',
        label: 'Dalam batas',
    },
};

function LatenessBadge({ lateness }: { lateness: ReportLateness }) {
    if (lateness === 'not_applicable') {
        return (
            <span className="text-muted-foreground text-sm" title="Tidak berlaku untuk status ini">
                —
            </span>
        );
    }

    const style = latenessStyles[lateness];

    return (
        <span className={cn('inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium whitespace-nowrap', style.badge)}>
            <span className={cn('size-1.5 rounded-full', style.dot)} aria-hidden="true" />
            {style.label}
        </span>
    );
}
