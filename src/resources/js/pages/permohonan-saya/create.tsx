import { DocumentUploadSection } from '@/components/document-upload-section';
import { InfoItem } from '@/components/info-item';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    Camera,
    CheckCircle2,
    CircleAlert,
    Clock3,
    ExternalLink,
    FileText,
    LoaderCircle,
    Send,
    UserPen,
} from 'lucide-react';
import { type FormEventHandler, useMemo, useState } from 'react';
import { type ApplicantProfile, type LetterTypeOption } from './types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Permohonan saya', href: '/permohonan-saya' },
    { title: 'Ajukan surat', href: '/permohonan-saya/create' },
];

interface PermohonanSayaCreateProps {
    letterTypes: LetterTypeOption[];
    applicant: ApplicantProfile;
}

interface SubmissionForm {
    jenis_surat_id: string;
    keterangan: string;
    pilihan_pas_foto: string;
    dokumen: Record<string, File | null>;
    [key: string]: string | Record<string, File | null>;
}

export default function PermohonanSayaCreate({ letterTypes, applicant }: PermohonanSayaCreateProps) {
    const [step, setStep] = useState<1 | 2>(1);

    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<SubmissionForm>({
        jenis_surat_id: '',
        keterangan: '',
        pilihan_pas_foto: '',
        dokumen: {},
    });

    const selectedLetterType = letterTypes.find((letterType) => String(letterType.id) === data.jenis_surat_id);
    const errorMap = errors as Record<string, string | undefined>;

    const profileDocMap = useMemo(() => {
        return Object.fromEntries(applicant.documents.map((doc) => [doc.key, doc]));
    }, [applicant.documents]);

    const profileMatchedIndices = useMemo(() => {
        if (!selectedLetterType) {
            return {};
        }

        const matched: Record<number, string> = {};

        selectedLetterType.dokumen_persyaratan.forEach((label, index) => {
            const normalized = label.trim();

            if (/^(foto|fotokopi|scan)?\s*ktp$/i.test(normalized) && profileDocMap.foto_ktp?.uploaded) {
                matched[index] = 'Foto KTP';
                return;
            }

            if (/^(foto|fotokopi|kartu|dokumen)?\s*npwp$/i.test(normalized) && profileDocMap.foto_npwp?.uploaded) {
                matched[index] = 'NPWP';
                return;
            }

            if (/pas\s*foto/i.test(normalized)) {
                if (selectedLetterType.warna_pas_foto === 'biru' && profileDocMap.pas_foto_biru?.uploaded) {
                    matched[index] = 'Pas Foto 3x4 Biru';
                } else if (selectedLetterType.warna_pas_foto === 'merah' && profileDocMap.pas_foto_merah?.uploaded) {
                    matched[index] = 'Pas Foto 3x4 Merah';
                } else if (profileDocMap.pas_foto_biru?.uploaded) {
                    matched[index] = 'Pas Foto 3x4 Biru';
                } else if (profileDocMap.pas_foto_merah?.uploaded) {
                    matched[index] = 'Pas Foto 3x4 Merah';
                }
            }
        });

        return matched;
    }, [selectedLetterType, profileDocMap]);

    const requiredPhotoDoc = useMemo(() => {
        if (!selectedLetterType || selectedLetterType.warna_pas_foto === 'tidak_perlu') {
            return null;
        }

        const hasBiru = profileDocMap.pas_foto_biru?.uploaded ?? false;
        const hasMerah = profileDocMap.pas_foto_merah?.uploaded ?? false;

        if (selectedLetterType.warna_pas_foto === 'biru') {
            return {
                label: 'Pas Foto 3x4 Latar Biru',
                doc: profileDocMap.pas_foto_biru ?? null,
                satisfied: hasBiru,
                canChoose: false,
            };
        }

        if (selectedLetterType.warna_pas_foto === 'merah') {
            return {
                label: 'Pas Foto 3x4 Latar Merah',
                doc: profileDocMap.pas_foto_merah ?? null,
                satisfied: hasMerah,
                canChoose: false,
            };
        }

        const chosenKey =
            data.pilihan_pas_foto === 'pas_foto_merah' && hasMerah
                ? 'pas_foto_merah'
                : hasBiru
                  ? 'pas_foto_biru'
                  : hasMerah
                    ? 'pas_foto_merah'
                    : null;

        return {
            label: 'Pas Foto 3x4 (Biru atau Merah)',
            doc: chosenKey ? (profileDocMap[chosenKey] ?? null) : null,
            satisfied: hasBiru || hasMerah,
            canChoose: hasBiru && hasMerah,
        };
    }, [selectedLetterType, profileDocMap, data.pilihan_pas_foto]);

    const handleLetterTypeChange = (value: string) => {
        const chosen = letterTypes.find((lt) => String(lt.id) === value);
        const defaultPhoto =
            chosen?.warna_pas_foto === 'merah'
                ? 'pas_foto_merah'
                : chosen?.warna_pas_foto === 'biru'
                  ? 'pas_foto_biru'
                  : profileDocMap.pas_foto_biru?.uploaded
                    ? 'pas_foto_biru'
                    : profileDocMap.pas_foto_merah?.uploaded
                      ? 'pas_foto_merah'
                      : '';

        setData((previous) => ({
            ...previous,
            jenis_surat_id: value,
            pilihan_pas_foto: defaultPhoto,
            dokumen: {},
        }));
        clearErrors();
    };

    const handleDocumentChange = (index: number, file: File | null) => {
        setData('dokumen', {
            ...data.dokumen,
            [index]: file,
        });
        clearErrors(`dokumen.${index}` as keyof SubmissionForm);
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        transform((formData) => ({
            ...formData,
            dokumen: Object.fromEntries(Object.entries(formData.dokumen).filter(([, file]) => file instanceof File)),
        }));

        post(route('permohonan-saya.store'), {
            forceFormData: true,
            onError: () => setStep(2),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ajukan surat" />

            <div className="mx-auto flex w-full max-w-5xl min-w-0 flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Ajukan surat"
                    description="Periksa data diri dari profil terlebih dahulu, lalu pilih jenis surat dan lengkapi persyaratan."
                    actions={
                        <div className="flex items-center gap-2" aria-label="Tahapan pengajuan">
                            <button
                                type="button"
                                onClick={() => setStep(1)}
                                className={cn(
                                    'inline-flex h-9 items-center gap-2 rounded-full px-3.5 text-xs font-semibold transition-colors',
                                    step === 1
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-primary-soft text-primary hover:bg-accent-soft',
                                )}
                            >
                                <span className="tabular-nums">1.</span> Data diri
                            </button>
                            <button
                                type="button"
                                onClick={() => setStep(2)}
                                className={cn(
                                    'inline-flex h-9 items-center gap-2 rounded-full px-3.5 text-xs font-semibold transition-colors',
                                    step === 2
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-secondary text-secondary-foreground hover:bg-muted',
                                )}
                            >
                                <span className="tabular-nums">2.</span> Jenis surat
                            </button>
                        </div>
                    }
                />

                {letterTypes.length === 0 ? (
                    <Card className="p-6">
                        <p className="text-foreground font-medium">Belum ada jenis surat yang bisa diajukan.</p>
                        <p className="text-muted-foreground mt-1 text-sm leading-relaxed">
                            Jenis surat sedang tidak tersedia. Hubungi perangkat desa untuk informasi lebih lanjut.
                        </p>
                        <Button asChild variant="outline" className="mt-5">
                            <Link href={route('permohonan-saya.index')}>Kembali ke permohonan saya</Link>
                        </Button>
                    </Card>
                ) : step === 1 ? (
                    <div className="space-y-6">
                        <Alert className="border-primary/20 bg-primary-soft/60 text-foreground">
                            <UserPen className="text-primary size-4" aria-hidden="true" />
                            <AlertTitle className="font-semibold">Data diri terisi otomatis dari Profil</AlertTitle>
                            <AlertDescription className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <span>
                                    Data diri tidak diedit di halaman ini. Bila terdapat kesalahan nama, NIK, alamat, atau berkas foto, silakan ubah di
                                    halaman Profil.
                                </span>
                                <Button asChild variant="outline" size="sm" className="shrink-0 bg-card">
                                    <Link href={route('profile.edit')}>
                                        <UserPen className="size-3.5" aria-hidden="true" />
                                        Edit di Profil
                                    </Link>
                                </Button>
                            </AlertDescription>
                        </Alert>

                        <Card>
                            <CardHeader>
                                <CardTitle>Langkah 1: Data diri pemohon</CardTitle>
                                <CardDescription>Pastikan seluruh identitas berikut sudah sesuai dengan KTP Anda.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                                    <InfoItem label="Nama lengkap">{applicant.nama}</InfoItem>
                                    <InfoItem label="NIK">
                                        <span className="tabular-nums">{applicant.nik_lengkap ?? applicant.nik}</span>
                                    </InfoItem>
                                    <InfoItem label="Nomor HP">
                                        <span className="tabular-nums">{applicant.no_hp ?? '-'}</span>
                                    </InfoItem>
                                    <InfoItem label="Alamat">{applicant.alamat ?? '-'}</InfoItem>
                                    <InfoItem label="NPWP">
                                        <span className="tabular-nums">{applicant.npwp ?? 'Belum diisi'}</span>
                                    </InfoItem>
                                    <InfoItem label="Pendidikan terakhir">{applicant.pendidikan_terakhir ?? 'Belum diisi'}</InfoItem>
                                </dl>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Berkas tersimpan di profil</CardTitle>
                                <CardDescription>
                                    Foto KTP dan pas foto 3x4 (latar biru/merah) akan dilampirkan otomatis sesuai kebutuhan jenis surat yang Anda pilih.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {applicant.documents.map((doc) => (
                                        <div
                                            key={doc.key}
                                            className="border-border bg-background/60 flex items-center justify-between gap-3 rounded-md border p-3.5"
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                {doc.uploaded && doc.is_image && doc.view_url ? (
                                                    <img
                                                        src={doc.view_url}
                                                        alt={doc.label}
                                                        className="border-border size-11 shrink-0 rounded-md border object-cover"
                                                    />
                                                ) : (
                                                    <span className="bg-muted text-muted-foreground flex size-11 shrink-0 items-center justify-center rounded-md">
                                                        <FileText className="size-4" aria-hidden="true" />
                                                    </span>
                                                )}
                                                <div className="min-w-0 space-y-1">
                                                    <p className="truncate text-sm font-medium">{doc.label}</p>
                                                    <span
                                                        className={cn(
                                                            'inline-flex h-5 items-center gap-1.5 rounded-full px-2 text-[11px] font-medium',
                                                            doc.uploaded ? 'bg-selesai-bg text-selesai-fg' : 'bg-diterima-bg text-diterima-fg',
                                                        )}
                                                    >
                                                        <span
                                                            className={cn(
                                                                'size-1.5 rounded-full',
                                                                doc.uploaded ? 'bg-selesai-dot' : 'bg-diterima-dot',
                                                            )}
                                                            aria-hidden="true"
                                                        />
                                                        {doc.uploaded ? 'Tersimpan' : 'Belum diunggah'}
                                                    </span>
                                                </div>
                                            </div>

                                            {doc.uploaded && doc.view_url && (
                                                <Button asChild variant="ghost" size="sm" className="h-8 shrink-0">
                                                    <a href={doc.view_url} target="_blank" rel="noopener noreferrer">
                                                        <ExternalLink className="size-3.5" aria-hidden="true" />
                                                        Lihat
                                                    </a>
                                                </Button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>

                        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                            <Button asChild variant="outline">
                                <Link href={route('permohonan-saya.index')}>Batal</Link>
                            </Button>
                            <div className="flex flex-col gap-2 sm:flex-row">
                                <Button asChild variant="secondary">
                                    <Link href={route('profile.edit')}>
                                        <UserPen className="size-4" aria-hidden="true" />
                                        Perbaiki di Profil
                                    </Link>
                                </Button>
                                <Button type="button" onClick={() => setStep(2)}>
                                    Lanjut pilih jenis surat
                                    <ArrowRight className="size-4" aria-hidden="true" />
                                </Button>
                            </div>
                        </div>
                    </div>
                ) : (
                    <form onSubmit={submit}>
                        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                            <div className="space-y-6">
                                <Card>
                                    <CardHeader>
                                        <CardTitle>Langkah 2: Pilih jenis surat</CardTitle>
                                        <CardDescription>Pilih layanan surat dan jelaskan keperluan permohonan Anda.</CardDescription>
                                    </CardHeader>

                                    <CardContent className="space-y-6">
                                        <div className="grid gap-2">
                                            <Label htmlFor="jenis_surat_id">Jenis surat</Label>
                                            <Select
                                                value={data.jenis_surat_id || undefined}
                                                onValueChange={handleLetterTypeChange}
                                                disabled={processing}
                                            >
                                                <SelectTrigger
                                                    id="jenis_surat_id"
                                                    aria-invalid={errors.jenis_surat_id ? true : undefined}
                                                    aria-required="true"
                                                >
                                                    <SelectValue placeholder="Pilih jenis surat" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {letterTypes.map((letterType) => (
                                                        <SelectItem key={letterType.id} value={String(letterType.id)}>
                                                            {letterType.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>

                                            {selectedLetterType && (
                                                <div className="bg-primary-soft/60 text-secondary-foreground mt-1 grid gap-2 rounded-md p-3.5 text-sm leading-relaxed">
                                                    <div className="flex items-start gap-2.5">
                                                        <Clock3 className="text-accent-ink mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                                        <span>
                                                            Batas waktu layanan{' '}
                                                            <strong className="font-semibold">{selectedLetterType.sla_jam} jam</strong> sejak
                                                            permohonan diterima.
                                                        </span>
                                                    </div>
                                                    <div className="flex items-start gap-2.5">
                                                        <Building2 className="text-accent-ink mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                                        <span>
                                                            Diverifikasi oleh <strong className="font-semibold">Bidang Umum</strong> lalu diproses{' '}
                                                            <strong className="font-semibold">{selectedLetterType.bidang_label}</strong>.
                                                        </span>
                                                    </div>
                                                </div>
                                            )}
                                            <InputError message={errors.jenis_surat_id} />
                                        </div>

                                        {requiredPhotoDoc && (
                                            <div className="border-border rounded-md border p-4">
                                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                                    <div className="flex items-start gap-3">
                                                        <span className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-md">
                                                            <Camera className="size-4" aria-hidden="true" />
                                                        </span>
                                                        <div className="space-y-1">
                                                            <p className="text-sm font-medium">{requiredPhotoDoc.label}</p>
                                                            {requiredPhotoDoc.satisfied ? (
                                                                <p className="text-selesai-fg flex items-center gap-1.5 text-xs font-medium">
                                                                    <CheckCircle2 className="size-3.5" aria-hidden="true" />
                                                                    Terlampir otomatis dari profil Anda.
                                                                </p>
                                                            ) : (
                                                                <p className="text-terlambat-fg flex items-center gap-1.5 text-xs font-medium">
                                                                    <CircleAlert className="size-3.5" aria-hidden="true" />
                                                                    Belum tersedia di profil Anda. Unggah di halaman Profil terlebih dahulu.
                                                                </p>
                                                            )}
                                                        </div>
                                                    </div>

                                                    {requiredPhotoDoc.doc?.view_url ? (
                                                        <img
                                                            src={requiredPhotoDoc.doc.view_url}
                                                            alt={requiredPhotoDoc.label}
                                                            className="border-border size-12 rounded-md border object-cover"
                                                        />
                                                    ) : (
                                                        <Button asChild variant="outline" size="sm">
                                                            <Link href={route('profile.edit')}>Unggah di Profil</Link>
                                                        </Button>
                                                    )}
                                                </div>

                                                {requiredPhotoDoc.canChoose && (
                                                    <div className="border-border mt-3 flex flex-wrap items-center gap-2 border-t pt-3">
                                                        <span className="text-muted-foreground text-xs">Pilih latar yang dilampirkan:</span>
                                                        {[
                                                            { value: 'pas_foto_biru', label: 'Latar biru' },
                                                            { value: 'pas_foto_merah', label: 'Latar merah' },
                                                        ].map((option) => (
                                                            <button
                                                                key={option.value}
                                                                type="button"
                                                                onClick={() => setData('pilihan_pas_foto', option.value)}
                                                                className={cn(
                                                                    'h-7 rounded-full px-3 text-xs font-medium transition-colors',
                                                                    data.pilihan_pas_foto === option.value
                                                                        ? 'bg-primary text-primary-foreground'
                                                                        : 'bg-secondary text-secondary-foreground hover:bg-muted',
                                                                )}
                                                            >
                                                                {option.label}
                                                            </button>
                                                        ))}
                                                    </div>
                                                )}

                                                <InputError message={errorMap.pas_foto} className="mt-2" />
                                            </div>
                                        )}

                                        <div className="grid gap-2">
                                            <Label htmlFor="keterangan">Keperluan permohonan</Label>
                                            <Textarea
                                                id="keterangan"
                                                value={data.keterangan}
                                                onChange={(event) => setData('keterangan', event.target.value)}
                                                disabled={processing}
                                                required
                                                maxLength={1000}
                                                aria-invalid={errors.keterangan ? true : undefined}
                                                placeholder="Contoh: Untuk keperluan pendaftaran sekolah anak."
                                            />
                                            <div className="flex flex-wrap items-start justify-between gap-2">
                                                <p className="text-muted-foreground text-sm leading-relaxed">
                                                    Jelaskan singkat keperluan surat agar petugas bisa menyiapkan dengan tepat.
                                                </p>
                                                <span className="text-muted-foreground text-xs tabular-nums">{data.keterangan.length}/1000</span>
                                            </div>
                                            <InputError message={errors.keterangan} />
                                        </div>
                                    </CardContent>
                                </Card>

                                <DocumentUploadSection
                                    requirements={selectedLetterType?.dokumen_persyaratan}
                                    files={data.dokumen}
                                    onChangeFile={handleDocumentChange}
                                    errors={errorMap}
                                    required
                                    disabled={processing}
                                    profileMatchedIndices={profileMatchedIndices}
                                />

                                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                                    <Button type="button" variant="outline" onClick={() => setStep(1)} disabled={processing}>
                                        <ArrowLeft className="size-4" aria-hidden="true" />
                                        Kembali ke data diri
                                    </Button>
                                    <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                                        {processing ? (
                                            <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                                        ) : (
                                            <Send className="size-4" aria-hidden="true" />
                                        )}
                                        Kirim permohonan
                                    </Button>
                                </div>
                            </div>

                            <aside className="flex flex-col gap-4">
                                <Card>
                                    <CardHeader>
                                        <CardTitle>Data pemohon</CardTitle>
                                        <CardDescription>Otomatis terisi dari profil akun Anda.</CardDescription>
                                    </CardHeader>
                                    <CardContent>
                                        <dl className="space-y-4">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Nama lengkap</dt>
                                                <dd className="mt-0.5 text-sm font-medium">{applicant.nama}</dd>
                                            </div>
                                            {applicant.desa_nama && (
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">Desa tujuan</dt>
                                                    <dd className="mt-0.5 text-sm font-medium">{applicant.desa_nama}</dd>
                                                </div>
                                            )}
                                            <div>
                                                <dt className="text-muted-foreground text-xs">NIK</dt>
                                                <dd className="mt-0.5 text-sm font-medium tabular-nums">{applicant.nik_lengkap ?? applicant.nik}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Nomor HP</dt>
                                                <dd className="mt-0.5 text-sm font-medium tabular-nums">{applicant.no_hp ?? '-'}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Alamat</dt>
                                                <dd className="mt-0.5 text-sm font-medium">{applicant.alamat ?? '-'}</dd>
                                            </div>
                                        </dl>
                                        <Button asChild variant="outline" size="sm" className="mt-5 w-full">
                                            <Link href={route('profile.edit')}>
                                                <UserPen className="size-3.5" aria-hidden="true" />
                                                Ubah data di Profil
                                            </Link>
                                        </Button>
                                    </CardContent>
                                </Card>
                            </aside>
                        </div>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
