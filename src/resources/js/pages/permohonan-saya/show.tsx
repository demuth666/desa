import { InfoItem } from '@/components/info-item';
import { PageHeader } from '@/components/page-header';
import { RequestDocumentsCard } from '@/components/request-documents-card';
import { RequestMessagesCard } from '@/components/request-messages-card';
import { RequestProgressTracker } from '@/components/request-progress-tracker';
import { StatusBadge } from '@/components/status-badge';
import { StatusTimeline } from '@/components/status-timeline';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatDateTimeWib } from '@/lib/date';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Info, XCircle } from 'lucide-react';
import { useState } from 'react';
import { CancelRequestDialog } from './cancel-request-dialog';
import { RevisionResubmitCard } from './revision-resubmit-card';
import { SurveyFormDialog } from './survey-form-dialog';
import { SurveyInvitation } from './survey-invitation';
import { SurveySummary } from './survey-summary';
import { type OwnRequestDetail } from './types';

interface PermohonanSayaShowProps {
    request: OwnRequestDetail;
}

export default function PermohonanSayaShow({ request }: PermohonanSayaShowProps) {
    const { flash } = usePage<SharedData>().props;
    const [cancelOpen, setCancelOpen] = useState(false);
    const [surveyOpen, setSurveyOpen] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Permohonan saya', href: '/permohonan-saya' },
        { title: request.nomor, href: route('permohonan-saya.show', request.id) },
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
                    description={`Diterima pada ${formatDateTimeWib(request.diterima_at)}${request.desa_nama ? ` · ${request.desa_nama}` : ''}${request.bidang_label ? ` · ${request.bidang_label}` : ''}.`}
                    actions={
                        request.can_cancel ? (
                            <Button
                                variant="outline"
                                onClick={() => setCancelOpen(true)}
                                className="text-destructive hover:bg-terlambat-bg hover:text-terlambat-fg w-full sm:w-auto"
                            >
                                <XCircle className="size-4" aria-hidden="true" />
                                Batalkan permohonan
                            </Button>
                        ) : undefined
                    }
                />

                <RequestProgressTracker
                    status={request.status}
                    verifikasiStatus={request.verifikasi_umum_status}
                    verifikasiOleh={request.diverifikasi_umum_oleh}
                    verifikasiAt={request.diverifikasi_umum_at}
                    bidangLabel={request.bidang_label}
                    petugas={request.petugas}
                    diterimaAt={request.diterima_at}
                    diprosesAt={request.diproses_at}
                    selesaiAt={request.selesai_at}
                />

                {request.can_resubmit && (
                    <RevisionResubmitCard
                        requestId={request.id}
                        revisionNote={request.verifikasi_umum_catatan ?? request.catatan}
                        documents={request.documents}
                    />
                )}

                {request.can_fill_survey && <SurveyInvitation onStart={() => setSurveyOpen(true)} />}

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
                                    <InfoItem label="Bidang pengelola">{request.bidang_label ?? 'Bidang Pelayanan'}</InfoItem>
                                    <InfoItem label="Verifikasi Bidang Umum">{request.verifikasi_umum_label}</InfoItem>
                                    <InfoItem label="Diterima">{formatDateTimeWib(request.diterima_at)}</InfoItem>
                                    <InfoItem label="Batas waktu">{formatDateTimeWib(request.due_at)}</InfoItem>
                                    {request.diproses_at && <InfoItem label="Mulai diproses">{formatDateTimeWib(request.diproses_at)}</InfoItem>}
                                    {request.selesai_at && <InfoItem label="Selesai">{formatDateTimeWib(request.selesai_at)}</InfoItem>}
                                    {request.petugas && <InfoItem label="Petugas">{request.petugas}</InfoItem>}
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
                                    <InfoItem label="Alamat">{request.pemohon.alamat ?? '-'}</InfoItem>
                                </dl>
                            </CardContent>
                        </Card>

                        <RequestDocumentsCard documents={request.documents} />

                        <RequestMessagesCard
                            messages={request.messages}
                            postUrl={route('permohonan-saya.messages.store', request.id)}
                            canSendMessage={request.can_send_message}
                            placeholder="Tulis balasan atau pertanyaan kepada petugas bidang..."
                        />

                        {request.survey && <SurveySummary survey={request.survey} />}

                        {request.can_cancel && (
                            <div className="border-border bg-muted/40 rounded-lg border p-5">
                                <p className="text-sm font-medium">Permohonan masih bisa dibatalkan</p>
                                <p className="text-muted-foreground mt-1 text-sm leading-relaxed">
                                    Pembatalan hanya bisa dilakukan selama status masih Diterima. Setelah diproses, hubungi perangkat desa bila ada
                                    perubahan.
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

            {cancelOpen && <CancelRequestDialog request={request} onClose={() => setCancelOpen(false)} />}
            {surveyOpen && <SurveyFormDialog request={request} onClose={() => setSurveyOpen(false)} />}
        </AppLayout>
    );
}
