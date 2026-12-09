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
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRight, CheckCircle2, CircleAlert, CircleCheck, ExternalLink, FileCheck2, Info } from 'lucide-react';
import { useState } from 'react';
import { StatusActionDialog } from './status-action-dialog';
import { transitionConfig } from './transitions';
import { type StaffRequestDetail, type TransitionTarget } from './types';
import { VerifyDocumentsDialog } from './verify-documents-dialog';

interface PermohonanShowProps {
    request: StaffRequestDetail;
}

export default function PermohonanShow({ request }: PermohonanShowProps) {
    const { flash } = usePage<SharedData>().props;
    const [selectedTransition, setSelectedTransition] = useState<TransitionTarget | null>(null);
    const [verifyMode, setVerifyMode] = useState<'approve' | 'revise' | null>(null);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Permohonan', href: '/permohonan' },
        { title: request.nomor, href: route('permohonan.show', request.id) },
    ];

    const uploadedProfileDocs = request.profile_documents.filter((doc) => doc.uploaded);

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
                    description={`Diterima pada ${formatDateTimeWib(request.diterima_at)}${request.desa_nama ? ` · ${request.desa_nama}` : ''} · Sumber ${request.sumber_label}${request.bidang_label ? ` · ${request.bidang_label}` : ''}.`}
                    actions={
                        <Button asChild variant="outline" className="w-full sm:w-auto">
                            <Link href={route('permohonan.index')}>Kembali ke daftar</Link>
                        </Button>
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

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
                    <div className="flex min-w-0 flex-col gap-6">
                        {request.can_verify_documents && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Verifikasi kelengkapan (Bidang Umum)</CardTitle>
                                    <CardDescription>
                                        Pastikan identitas pemohon dan seluruh berkas memenuhi syarat {request.jenis_surat.nama}.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <div className="border-border bg-muted/40 space-y-2 rounded-md border p-4 text-sm">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="font-medium">Status verifikasi saat ini</span>
                                            <span
                                                className={cn(
                                                    'inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium',
                                                    request.verifikasi_umum_status === 'disetujui'
                                                        ? 'bg-selesai-bg text-selesai-fg'
                                                        : request.verifikasi_umum_status === 'perlu_revisi'
                                                          ? 'bg-perlu-revisi-bg text-perlu-revisi-fg'
                                                          : 'bg-diterima-bg text-diterima-fg',
                                                )}
                                            >
                                                {request.verifikasi_umum_label}
                                            </span>
                                        </div>

                                        {request.jenis_surat.warna_pas_foto_label !== 'Tidak diperlukan' && (
                                            <p className="text-muted-foreground text-xs">
                                                Syarat pas foto: <span className="text-foreground font-medium">{request.jenis_surat.warna_pas_foto_label}</span>
                                            </p>
                                        )}

                                        {request.jenis_surat.dokumen_persyaratan.length > 0 && (
                                            <p className="text-muted-foreground text-xs">
                                                Syarat berkas:{' '}
                                                <span className="text-foreground font-medium">
                                                    {request.jenis_surat.dokumen_persyaratan.join(', ')}
                                                </span>
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex flex-col gap-2 sm:flex-row">
                                        <Button type="button" onClick={() => setVerifyMode('approve')} className="flex-1">
                                            <CheckCircle2 className="size-4" aria-hidden="true" />
                                            Dokumen sesuai & teruskan
                                        </Button>
                                        <Button type="button" variant="outline" onClick={() => setVerifyMode('revise')} className="flex-1">
                                            <AlertCircle className="size-4" aria-hidden="true" />
                                            Minta revisi ke pemohon
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle>Informasi permohonan</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                                    <InfoItem label="Nomor permohonan">
                                        <span className="tabular-nums">{request.nomor}</span>
                                    </InfoItem>
                                    {request.desa_nama && <InfoItem label="Desa">{request.desa_nama}</InfoItem>}
                                    <InfoItem label="Jenis surat">{request.jenis_surat.nama}</InfoItem>
                                    <InfoItem label="Bidang pengelola">{request.bidang_label ?? 'Kasi Pelayanan'}</InfoItem>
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
                            <CardContent className="space-y-5">
                                <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                                    <InfoItem label="Nama lengkap">{request.pemohon.nama}</InfoItem>
                                    <InfoItem label="NIK">
                                        <span className="tabular-nums">{request.pemohon.nik}</span>
                                    </InfoItem>
                                    <InfoItem label="Nomor HP">
                                        <span className="tabular-nums">{request.pemohon.no_hp ?? '-'}</span>
                                    </InfoItem>
                                    <InfoItem label="Alamat">{request.pemohon.alamat ?? '-'}</InfoItem>
                                    {request.pemohon.npwp && (
                                        <InfoItem label="NPWP">
                                            <span className="tabular-nums">{request.pemohon.npwp}</span>
                                        </InfoItem>
                                    )}
                                    {request.pemohon.pendidikan_terakhir && (
                                        <InfoItem label="Pendidikan terakhir">{request.pemohon.pendidikan_terakhir}</InfoItem>
                                    )}
                                </dl>

                                {uploadedProfileDocs.length > 0 && (
                                    <div className="border-border border-t pt-4">
                                        <p className="text-muted-foreground mb-3 text-xs font-medium">Berkas profil pemohon</p>
                                        <div className="grid gap-2.5 sm:grid-cols-2">
                                            {uploadedProfileDocs.map((doc) => (
                                                <div
                                                    key={doc.key}
                                                    className="border-border flex items-center justify-between gap-2 rounded-md border p-3"
                                                >
                                                    <div className="flex min-w-0 items-center gap-2.5">
                                                        <FileCheck2 className="text-selesai-fg size-4 shrink-0" aria-hidden="true" />
                                                        <span className="truncate text-xs font-medium">{doc.label}</span>
                                                    </div>
                                                    {doc.view_url && (
                                                        <Button asChild variant="ghost" size="sm" className="h-7 px-2 text-xs">
                                                            <a href={doc.view_url} target="_blank" rel="noopener noreferrer">
                                                                <ExternalLink className="size-3.5" aria-hidden="true" />
                                                                Lihat
                                                            </a>
                                                        </Button>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        <RequestDocumentsCard documents={request.documents} />

                        <RequestMessagesCard
                            messages={request.messages}
                            postUrl={route('permohonan.messages.store', request.id)}
                            canSendMessage={request.can_send_message}
                            placeholder="Kirim pesan ke pemohon terkait kelengkapan atau revisi data/dokumen..."
                        />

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

                        {request.is_final && (
                            <div className="border-border bg-muted/40 rounded-lg border p-5">
                                <p className="text-sm font-medium">Permohonan sudah berada pada status akhir</p>
                                <p className="text-muted-foreground mt-1 text-sm leading-relaxed">
                                    Permohonan dengan status selesai, ditolak, atau dibatalkan tidak dapat diubah lagi.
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

            {verifyMode && <VerifyDocumentsDialog request={request} mode={verifyMode} onClose={() => setVerifyMode(null)} />}
        </AppLayout>
    );
}
