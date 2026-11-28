import { PageHeader } from '@/components/page-header';
import { StatusBadge, statusDotClassName } from '@/components/status-badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatDateTimeWib, formatRelativeWib } from '@/lib/date';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Info, XCircle } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { CancelRequestDialog } from './cancel-request-dialog';
import { type OwnRequestDetail } from './types';

interface PermohonanSayaShowProps {
    request: OwnRequestDetail;
}

export default function PermohonanSayaShow({ request }: PermohonanSayaShowProps) {
    const { flash } = usePage<SharedData>().props;
    const [cancelOpen, setCancelOpen] = useState(false);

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
                    description={`Diterima pada ${formatDateTimeWib(request.diterima_at)}.`}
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
                                </dl>
                            </CardContent>
                        </Card>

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
                            {request.timeline.length === 0 ? (
                                <p className="text-muted-foreground text-sm">Belum ada catatan status untuk permohonan ini.</p>
                            ) : (
                                <div className="relative">
                                    <span className="bg-border absolute top-2 bottom-2 left-[7px] w-px" aria-hidden="true" />
                                    <ol className="relative space-y-6">
                                        {request.timeline.map((entry) => (
                                            <li key={entry.id} className="relative pl-7">
                                                <span
                                                    className={cn(
                                                        'ring-card absolute top-1.5 left-0 size-3.5 rounded-full ring-4',
                                                        statusDotClassName(entry.status),
                                                    )}
                                                    aria-hidden="true"
                                                />
                                                <p className="text-sm font-medium">{entry.status_label}</p>
                                                <p className="text-muted-foreground mt-0.5 text-xs tabular-nums">
                                                    {formatDateTimeWib(entry.created_at)}
                                                </p>
                                                <p className="text-muted-foreground mt-0.5 text-xs">
                                                    {formatRelativeWib(entry.created_at)}
                                                    {entry.actor ? ` · Oleh ${entry.actor}` : ''}
                                                </p>
                                                {entry.catatan && (
                                                    <p className="bg-muted/60 mt-2 rounded-md p-3 text-sm leading-relaxed">{entry.catatan}</p>
                                                )}
                                            </li>
                                        ))}
                                    </ol>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            {cancelOpen && <CancelRequestDialog request={request} onClose={() => setCancelOpen(false)} />}
        </AppLayout>
    );
}

function InfoItem({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div>
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium break-words">{children}</dd>
        </div>
    );
}
