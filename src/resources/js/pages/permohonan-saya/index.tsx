import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { StatusBadge, statusDotClassName } from '@/components/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatDateTimeWib, formatShortDateWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CircleAlert, CircleCheck, Plus } from 'lucide-react';
import { SurveyInvitation } from './survey-invitation';
import { type OwnRequestSummary, type Paginated, type TimelinePreviewEntry } from './types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Permohonan saya', href: '/permohonan-saya' }];

interface PermohonanSayaIndexProps {
    requests: Paginated<OwnRequestSummary>;
}

export default function PermohonanSayaIndex({ requests }: PermohonanSayaIndexProps) {
    const { auth, flash } = usePage<SharedData>().props;
    const firstName = auth.user.name.split(' ')[0];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Permohonan saya" />

            <div className="mx-auto flex w-full max-w-5xl min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title={`Halo, ${firstName}.`}
                    description="Pantau proses permohonan surat Anda. Setiap perubahan status tercatat di linimasa."
                    actions={
                        <Button asChild size="lg" className="w-full sm:w-auto">
                            <Link href={route('permohonan-saya.create')}>
                                <Plus className="size-4" aria-hidden="true" />
                                Ajukan surat
                            </Link>
                        </Button>
                    }
                />

                {flash.success && (
                    <Alert className="border-selesai-dot/30 bg-selesai-bg text-selesai-fg">
                        <CircleCheck className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Berhasil</AlertTitle>
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}

                {flash.error && (
                    <Alert className="border-terlambat-dot/30 bg-terlambat-bg text-terlambat-fg [&>svg]:text-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Tidak bisa dilakukan</AlertTitle>
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                <section className="flex flex-col gap-4">
                    <div className="flex items-baseline justify-between gap-4">
                        <h2 className="font-display text-xl font-medium tracking-[-0.01em]">Permohonan Anda</h2>
                        {requests.total > 0 && (
                            <p className="text-muted-foreground text-sm">
                                <span className="text-foreground font-medium tabular-nums">{requests.total}</span> permohonan
                            </p>
                        )}
                    </div>

                    {requests.data.length === 0 ? (
                        <Card>
                            <EmptyState
                                title="Belum ada permohonan"
                                description="Yuk, ajukan surat pertama Anda. Proses dan statusnya bisa dipantau dari sini."
                                action={
                                    <Button asChild>
                                        <Link href={route('permohonan-saya.create')}>
                                            <Plus className="size-4" aria-hidden="true" />
                                            Ajukan surat
                                        </Link>
                                    </Button>
                                }
                            />
                        </Card>
                    ) : (
                        <ul className="grid gap-4">
                            {requests.data.map((request) => (
                                <li key={request.id}>
                                    <RequestCard request={request} />
                                </li>
                            ))}
                        </ul>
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
                </section>
            </div>
        </AppLayout>
    );
}

function RequestCard({ request }: { request: OwnRequestSummary }) {
    return (
        <Card className="p-5 sm:p-6">
            <div className="flex flex-col gap-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0 space-y-1">
                        <p className="text-muted-foreground text-xs font-medium tracking-[0.02em] tabular-nums">
                            {request.nomor}
                            {request.bidang_label ? ` · ${request.bidang_label}` : ''}
                        </p>
                        <h3 className="text-lg leading-snug font-semibold tracking-[-0.01em]">{request.jenis_surat}</h3>
                    </div>
                    <StatusBadge status={request.status} />
                </div>

                {request.status === 'perlu_revisi' && (
                    <div className="border-perlu-revisi-dot/40 bg-perlu-revisi-bg/50 text-perlu-revisi-fg rounded-md border px-3.5 py-2.5 text-xs font-medium">
                        Ada catatan revisi dari petugas. Buka detail permohonan untuk memperbaiki data atau unggah ulang berkas.
                    </div>
                )}

                {request.keterangan && <p className="text-muted-foreground line-clamp-2 text-sm leading-relaxed">{request.keterangan}</p>}

                <div className="border-border grid gap-4 border-t pt-4 sm:grid-cols-2">
                    <div>
                        <p className="text-muted-foreground text-xs">Diterima</p>
                        <p className="mt-0.5 text-sm font-medium tabular-nums">{formatDateTimeWib(request.diterima_at)}</p>
                    </div>
                    <div>
                        <p className="text-muted-foreground text-xs">Batas waktu</p>
                        <p className="mt-0.5 text-sm font-medium tabular-nums">{formatDateTimeWib(request.due_at)}</p>
                    </div>
                </div>

                <TimelinePreview entries={request.timeline} />

                {request.can_fill_survey && <SurveyInvitation detailHref={route('permohonan-saya.show', request.id)} />}

                <div className="border-border flex justify-end border-t pt-3">
                    <Button asChild variant="ghost" size="sm" className="h-11 w-full justify-center sm:h-9 sm:w-auto">
                        <Link href={route('permohonan-saya.show', request.id)}>
                            Lihat detail
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                </div>
            </div>
        </Card>
    );
}

function TimelinePreview({ entries }: { entries: TimelinePreviewEntry[] }) {
    if (entries.length === 0) {
        return null;
    }

    return (
        <ol className="flex flex-wrap items-center gap-x-3 gap-y-2" aria-label="Linimasa status">
            {entries.map((entry, index) => (
                <li key={`${entry.status}-${index}`} className="flex items-center gap-2">
                    {index > 0 && <span className="bg-border h-px w-4" aria-hidden="true" />}
                    <span className={cn('size-2 rounded-full', statusDotClassName(entry.status))} aria-hidden="true" />
                    <span className="text-foreground text-xs font-medium">{entry.status_label}</span>
                    {entry.created_at && <span className="text-muted-foreground text-xs tabular-nums">{formatShortDateWib(entry.created_at)}</span>}
                </li>
            ))}
        </ol>
    );
}
