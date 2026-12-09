import { KpiCard } from '@/components/dashboard/kpi-card';
import { LateTable } from '@/components/dashboard/late-table';
import { LetterTypeList } from '@/components/dashboard/letter-type-list';
import { OfficerTable } from '@/components/dashboard/officer-table';
import { PeriodFilter } from '@/components/dashboard/period-filter';
import { StatusComposition } from '@/components/dashboard/status-composition';
import { SurveyComments } from '@/components/dashboard/survey-comments';
import { TrendPanel } from '@/components/dashboard/trend-panel';
import { EmptyState } from '@/components/empty-state';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatDateRangeWib, inclusiveDayCount } from '@/lib/date';
import { formatDecimal, formatInteger, formatPercent } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem, SharedData, VillageOption } from '@/types';
import type {
    DashboardAttentionItem,
    DashboardDateLimits,
    DashboardFilters,
    DashboardLetterType,
    DashboardOfficer,
    DashboardPeriod,
    DashboardStatusSlice,
    DashboardSummary,
    DashboardSurveyComment,
    DashboardTrendMode,
    DashboardTrends,
} from '@/types/dashboard';
import { Head, router, usePage } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface DashboardProps {
    filters: DashboardFilters;
    villages?: VillageOption[];
    canFilterVillage?: boolean;
    activeVillageName?: string | null;
    dateLimits: DashboardDateLimits;
    summary: DashboardSummary;
    statuses: DashboardStatusSlice[];
    letterTypes: DashboardLetterType[];
    officers: DashboardOfficer[];
    attention: DashboardAttentionItem[];
    trends: DashboardTrends;
    surveyComments: DashboardSurveyComment[];
}

interface DashboardPageProps extends DashboardProps, SharedData {
    errors: Record<string, string>;
}

export default function Dashboard({
    filters,
    villages = [],
    canFilterVillage = false,
    activeVillageName = null,
    dateLimits,
    summary,
    statuses,
    letterTypes,
    officers,
    attention,
    trends,
    surveyComments,
}: DashboardProps) {
    const { errors } = usePage<DashboardPageProps>().props;
    const [trendMode, setTrendMode] = useState<DashboardTrendMode>('daily');
    const [isLoading, setIsLoading] = useState(false);

    const rangeLabel = formatDateRangeWib(filters.start, filters.end);
    const dayCount = inclusiveDayCount(filters.start, filters.end);
    const trend = trends[trendMode];
    const errorMessage = errors.period ?? errors.start ?? errors.end ?? errors.desa_id;
    const currentDesaId = filters.desa_id ?? '';
    const selectedVillageName =
        activeVillageName ??
        (currentDesaId !== '' ? (villages.find((village) => String(village.id) === currentDesaId)?.nama ?? null) : null);

    const visit = (params: Record<string, string>) => {
        const nextParams = { ...params };
        if (nextParams.desa_id === '') {
            delete nextParams.desa_id;
        }

        router.get(route('dashboard'), nextParams, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsLoading(true),
            onFinish: () => setIsLoading(false),
        });
    };

    const applyPeriod = (period: DashboardPeriod) => {
        visit(currentDesaId !== '' ? { period, desa_id: currentDesaId } : { period });
    };

    const applyCustomRange = (start: string, end: string) => {
        visit(currentDesaId !== '' ? { period: 'custom', start, end, desa_id: currentDesaId } : { period: 'custom', start, end });
    };

    const applyVillage = (value: string) => {
        const desaId = value === 'all' ? '' : value;
        const baseParams: Record<string, string> =
            filters.period === 'custom'
                ? { period: 'custom', start: filters.start, end: filters.end }
                : { period: filters.period };

        visit(desaId !== '' ? { ...baseParams, desa_id: desaId } : baseParams);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div
                aria-busy={isLoading}
                className={cn(
                    'mx-auto flex w-full max-w-[1400px] min-w-0 flex-1 flex-col gap-6 p-4 transition-opacity duration-150 ease-out md:p-6 lg:p-8',
                    isLoading && 'opacity-70',
                )}
            >
                <header className="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="min-w-0 space-y-2">
                        <h1 className="font-display text-[1.875rem] leading-[1.1] font-medium tracking-[-0.015em] text-balance sm:text-[2rem]">
                            Ringkasan pelayanan
                        </h1>
                        <p className="text-muted-foreground max-w-2xl text-sm leading-relaxed">
                            Permohonan surat {selectedVillageName ?? 'seluruh desa'} pada {rangeLabel}, dihitung dari waktu diterima.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 lg:shrink-0">
                        {canFilterVillage && villages.length > 0 && (
                            <div className="w-full sm:w-52">
                                <Select value={currentDesaId || 'all'} onValueChange={applyVillage}>
                                    <SelectTrigger aria-label="Filter desa dashboard">
                                        <SelectValue placeholder="Semua desa" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">Semua desa</SelectItem>
                                        {villages.map((village) => (
                                            <SelectItem key={village.id} value={String(village.id)}>
                                                {village.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        )}
                        <PeriodFilter
                            period={filters.period}
                            customStart={filters.start}
                            customEnd={filters.end}
                            dateLimits={dateLimits}
                            onPeriodChange={applyPeriod}
                            onCustomRangeChange={applyCustomRange}
                        />
                    </div>
                </header>

                {errorMessage && (
                    <Alert className="border-terlambat-dot/30 bg-terlambat-bg text-terlambat-fg [&>svg]:text-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Periode tidak valid</AlertTitle>
                        <AlertDescription>{errorMessage}</AlertDescription>
                    </Alert>
                )}

                {summary.total === 0 ? (
                    <Card className="p-0">
                        <EmptyState
                            title="Belum ada permohonan pada periode ini"
                            description="Pilih periode lain untuk melihat ringkasan pelayanan desa."
                            action={
                                <Button type="button" onClick={() => applyPeriod('month')}>
                                    Tampilkan bulan ini
                                </Button>
                            }
                        />
                    </Card>
                ) : (
                    <div className="flex flex-col gap-4">
                        <section aria-label="Ringkasan indikator" className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                            <KpiCard
                                label="Total permohonan"
                                value={formatInteger(summary.total)}
                                meta={dayCount === 1 ? 'Satu hari pelayanan' : `${dayCount} hari dalam periode`}
                            />
                            <KpiCard
                                label="Selesai"
                                value={formatInteger(summary.completed)}
                                meta={
                                    summary.completed === 0
                                        ? 'Belum ada yang selesai'
                                        : `${formatPercent(summary.completion_rate)} tingkat penyelesaian`
                                }
                            />
                            <KpiCard
                                label="Diproses"
                                value={formatInteger(summary.processing)}
                                meta={summary.received === 0 ? 'Tidak ada yang menunggu' : `${formatInteger(summary.received)} belum diambil`}
                            />
                            <KpiCard
                                label="Terlambat"
                                value={formatInteger(summary.late)}
                                meta={summary.late === 0 ? 'Tidak ada pada periode ini' : `${formatInteger(summary.near_late)} hampir lewat batas`}
                                tone={summary.late > 0 ? 'late' : 'default'}
                            />
                            <KpiCard
                                label="Rata-rata durasi"
                                value={summary.completed === 0 ? '—' : formatDecimal(summary.avg_duration_hours)}
                                suffix={summary.completed === 0 ? undefined : 'jam'}
                                meta={
                                    summary.completed === 0
                                        ? 'Belum ada permohonan selesai'
                                        : `Median ${formatDecimal(summary.median_duration_hours)} jam · maks ${formatDecimal(
                                              summary.max_duration_hours,
                                          )} jam`
                                }
                            />
                            <KpiCard
                                label="Rata-rata skor kepuasan"
                                value={summary.survey_count === 0 ? '—' : formatDecimal(summary.avg_survey_score, 2)}
                                suffix={summary.survey_count === 0 ? undefined : 'dari 5'}
                                meta={
                                    summary.survey_count === 0
                                        ? 'Belum ada survei pada periode ini'
                                        : `${formatInteger(summary.survey_count)} survei warga terisi`
                                }
                            />
                        </section>

                        <TrendPanel points={trend} mode={trendMode} rangeLabel={rangeLabel} onModeChange={setTrendMode} />

                        <div className="grid min-w-0 items-start gap-4 lg:grid-cols-12">
                            <div className="min-w-0 lg:col-span-5">
                                <StatusComposition
                                    statuses={statuses}
                                    total={summary.total}
                                    completed={summary.completed}
                                    onTimeRate={summary.on_time_rate}
                                />
                            </div>
                            <div className="min-w-0 lg:col-span-7">
                                <LetterTypeList types={letterTypes} />
                            </div>
                        </div>

                        <SurveyComments comments={surveyComments} surveyCount={summary.survey_count} />

                        <OfficerTable officers={officers} completed={summary.completed} />

                        <LateTable items={attention} lateCount={summary.late} nearLateCount={summary.near_late} />

                        <p className="text-muted-foreground text-center text-[11px]">{dayCount} hari dalam periode ini · semua waktu dalam WIB</p>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
