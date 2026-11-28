import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { Clock3, LoaderCircle, Send } from 'lucide-react';
import { type FormEventHandler } from 'react';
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
    [key: string]: string;
}

export default function PermohonanSayaCreate({ letterTypes, applicant }: PermohonanSayaCreateProps) {
    const { data, setData, post, processing, errors } = useForm<SubmissionForm>({
        jenis_surat_id: '',
        keterangan: '',
    });

    const selectedLetterType = letterTypes.find((letterType) => String(letterType.id) === data.jenis_surat_id);

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('permohonan-saya.store'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Ajukan surat" />

            <div className="mx-auto flex w-full max-w-5xl min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Ajukan surat"
                    description="Pilih jenis surat dan jelaskan keperluan Anda. Data pemohon diambil otomatis dari profil akun."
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
                ) : (
                    <form onSubmit={submit}>
                        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                            <Card>
                                <CardHeader>
                                    <CardTitle>Detail permohonan</CardTitle>
                                    <CardDescription>Isian ini dipakai perangkat desa untuk memproses surat Anda.</CardDescription>
                                </CardHeader>

                                <CardContent className="space-y-6">
                                    <div className="grid gap-2">
                                        <Label htmlFor="jenis_surat_id">Jenis surat</Label>
                                        <Select
                                            value={data.jenis_surat_id || undefined}
                                            onValueChange={(value) => setData('jenis_surat_id', value)}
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
                                            <div className="bg-primary-soft/60 text-secondary-foreground mt-1 flex items-start gap-2.5 rounded-md p-3 text-sm leading-relaxed">
                                                <Clock3 className="text-accent-ink mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                                <span>
                                                    Batas waktu layanan <strong className="font-semibold">{selectedLetterType.sla_jam} jam</strong>{' '}
                                                    sejak permohonan diterima.
                                                </span>
                                            </div>
                                        )}
                                        <InputError message={errors.jenis_surat_id} />
                                    </div>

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

                                <CardFooter className="border-border flex flex-col-reverse gap-2 border-t pt-6 sm:flex-row sm:justify-end">
                                    <Button asChild variant="outline" className="w-full sm:w-auto">
                                        <Link href={route('permohonan-saya.index')}>Batal</Link>
                                    </Button>
                                    <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                                        {processing ? (
                                            <LoaderCircle className="size-4 animate-spin" />
                                        ) : (
                                            <Send className="size-4" aria-hidden="true" />
                                        )}
                                        Kirim permohonan
                                    </Button>
                                </CardFooter>
                            </Card>

                            <aside className="flex flex-col gap-4">
                                <Card>
                                    <CardHeader>
                                        <CardTitle>Data pemohon</CardTitle>
                                        <CardDescription>Data ini dipakai sesuai profil akun Anda.</CardDescription>
                                    </CardHeader>
                                    <CardContent>
                                        <dl className="space-y-4">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Nama lengkap</dt>
                                                <dd className="mt-0.5 text-sm font-medium">{applicant.nama}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">NIK</dt>
                                                <dd className="mt-0.5 text-sm font-medium tabular-nums">{applicant.nik}</dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">Nomor HP</dt>
                                                <dd className="mt-0.5 text-sm font-medium tabular-nums">{applicant.no_hp ?? '-'}</dd>
                                            </div>
                                        </dl>
                                    </CardContent>
                                </Card>

                                <div className="border-border bg-muted/40 rounded-lg border p-5">
                                    <p className="text-sm leading-relaxed">
                                        Pastikan nama dan NIK sesuai KTP. Jika ada yang perlu diperbaiki, hubungi perangkat desa sebelum mengirim
                                        permohonan.
                                    </p>
                                </div>
                            </aside>
                        </div>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
