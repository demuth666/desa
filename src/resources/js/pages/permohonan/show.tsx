import { InfoItem } from '@/components/info-item';
import { PageHeader } from '@/components/page-header';
import { RequestDocumentsCard } from '@/components/request-documents-card';
import { StatusBadge } from '@/components/status-badge';
import { StatusTimeline } from '@/components/status-timeline';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatDateTimeWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CircleAlert, CircleCheck, Info } from 'lucide-react';
import { useState } from 'react';
import { StatusActionDialog } from './status-action-dialog';
import { transitionConfig } from './transitions';
import { type StaffRequestDetail, type TransitionTarget } from './types';

interface PermohonanShowProps {
    request: StaffRequestDetail;
}

export default function PermohonanShow({ request }: PermohonanShowProps) {
    const { flash } = usePage<SharedData>().props;
    const [selectedTransition, setSelectedTransition] = useState<TransitionTarget | null>(null);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Permohonan', href: '/permohonan' },
        { title: request.nomor, href: route('permohonan.show', request.id) },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={request.nomor} />

            <div className="mx-auto flex w-full max-w-6xl min-w-0 flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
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

                <PageHeader
                    eyebrow={request.nomor}
                    title={request.jenis_surat.nama}
                    status={<StatusBadge status={request.status} />}
                    description={`Diterima pada ${formatDateTimeWib(request.diterima_at)} · Sumber ${request.sumber_label}.`}
                    actions={
                        <Button asChild variant="outline" className="w-full sm:w-auto">
                            <Link href={route('permohonan.index')}>Kembali ke daftar</Link>
                        </Button>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Informasi permohonan</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                                    <InfoItem label="Nomor permohonan">
                                        <span className="tabular-nums">{request.nomor}</span>
                                    </InfoItem>
                                    <InfoItem label="Jenis surat">{request.jenis_surat.nama}</InfoItem>
                                    <InfoItem label="Sumber">{request.sumber_label}</InfoItem>
                                    <InfoItem label="Diterima">{formatDateTimeWib(request.diterima_at)}</InfoItem>
                                    <InfoItem label="Batas waktu">{formatDateTimeWib(request.due_at)}</InfoItem>
                                    {request.diproses_at && <InfoItem label="Mulai diproses">{formatDateTimeWib(request.diproses_at)}</InfoItem>}
                                    {request.selesai_at && <InfoItem label="Selesai">{formatDateTimeWib(request.selesai_at)}</InfoItem>}
                                    <InfoItem label="Petugas">{request.petugas ?? 'Belum ada petugas'}</InfoItem>
                                </dl>

                                <div className="border-border mt-6 border-t pt-5">
                                    <p className="text-muted-foreground text-xs">Keperluan</p>
                                    <p className="mt-1 text-sm leading-relaxed">{request.keterangan ?? '-'}</p>
                                </div>

                                {request.catatan && (
                                    <div className="bg-muted/50 mt-5 flex items-start gap-3 rounded-md p-4">
                                        <Info className="text-muted-foreground mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                        <div className="space-y-1">
                                            <p className="text-sm font-medium">Catatan petugas</p>
                                            <p className="text-muted-foreground text-sm leading-relaxed">{request.catatan}</p>
                                        </div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Data pemohon</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                                    <InfoItem label="Nama lengkap">{request.pemohon.nama}</InfoItem>
                                    <InfoItem label="NIK">
                                        <span className="tabular-nums">{request.pemohon.nik}</span>
                                    </InfoItem>
                                    <InfoItem label="Nomor HP">
                                        <span className="tabular-nums">{request.pemohon.no_hp ?? '-'}</span>
                                    </InfoItem>
                                </dl>
                            </CardContent>
                        </Card>

                        <RequestDocumentsCard documents={request.documents} />

                        {request.can_update_status && request.valid_transitions.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Perbarui status</CardTitle>
                                    <CardDescription>Hanya tindakan yang sesuai dengan status saat ini yang ditampilkan.</CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-2">
                                    {request.valid_transitions.map((transition) => {
                                        const config = transitionConfig[transition];
                                        const Icon = config.icon;

                                        return (
                                            <Button
                                                key={transition}
                                                type="button"
                                                variant={config.destructive ? 'outline' : 'default'}
                                                className={cn(
                                                    'h-11 w-full justify-start',
                                                    config.destructive && 'text-destructive hover:bg-terlambat-bg hover:text-terlambat-fg',
                                                )}
                                                onClick={() => setSelectedTransition(transition)}
                                            >
                                                <Icon className="size-4" aria-hidden="true" />
                                                <span className="flex-1 text-left">{config.label}</span>
                                                <ArrowRight className="size-4" aria-hidden="true" />
                                            </Button>
                                        );
                                    })}
                                </CardContent>
                            </Card>
                        )}

                        {!request.can_update_status && (
                            <div className="border-border bg-muted/40 rounded-lg border p-5">
                                <p className="text-sm font-medium">
                                    {request.is_final ? 'Tidak ada tindakan status yang tersedia' : 'Akses baca saja'}
                                </p>
                                <p className="text-muted-foreground mt-1 text-sm leading-relaxed">
                                    {request.is_final
                                        ? 'Permohonan berada di status akhir. Status akhir tidak dapat diubah lagi.'
                                        : 'Anda dapat melihat seluruh informasi dan linimasa permohonan. Perubahan status dilakukan oleh admin atau perangkat desa.'}
                                </p>
                            </div>
                        )}
                    </div>

                    <Card className="self-start">
                        <CardHeader>
                            <CardTitle>Linimasa status</CardTitle>
                            <CardDescription>Setiap perubahan status tercatat di sini.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <StatusTimeline entries={request.timeline} />
                        </CardContent>
                    </Card>
                </div>
            </div>

            {selectedTransition && (
                <StatusActionDialog request={request} transition={selectedTransition} onClose={() => setSelectedTransition(null)} />
            )}
        </AppLayout>
    );
}
