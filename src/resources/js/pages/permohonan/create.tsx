import { DocumentUploadSection } from '@/components/document-upload-section';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type VillageOption } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { Clock3, FilePlus2, Link2, LoaderCircle, Save } from 'lucide-react';
import { type FormEventHandler } from 'react';
import { type LetterTypeOption } from './types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Permohonan', href: '/permohonan' },
    { title: 'Input manual', href: '/permohonan/create' },
];

interface PermohonanCreateProps {
    letterTypes: LetterTypeOption[];
    defaultDiterimaAt: string;
    canSelectVillage?: boolean;
    villages?: VillageOption[];
    actorVillageName?: string | null;
}

interface ManualRequestForm {
    desa_id: string;
    nama_pemohon: string;
    nik_pemohon: string;
    no_hp_pemohon: string;
    jenis_surat_id: string;
    keterangan: string;
    diterima_at: string;
    dokumen: Record<string, File | null>;
    [key: string]: string | Record<string, File | null>;
}

export default function PermohonanCreate({
    letterTypes,
    defaultDiterimaAt,
    canSelectVillage = false,
    villages = [],
    actorVillageName = null,
}: PermohonanCreateProps) {
    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<ManualRequestForm>({
        desa_id: canSelectVillage && villages.length === 1 ? String(villages[0].id) : '',
        nama_pemohon: '',
        nik_pemohon: '',
        no_hp_pemohon: '',
        jenis_surat_id: '',
        keterangan: '',
        diterima_at: defaultDiterimaAt,
        dokumen: {},
    });

    const selectedLetterType = letterTypes.find((letterType) => String(letterType.id) === data.jenis_surat_id);
    const errorMap = errors as Record<string, string | undefined>;

    const handleLetterTypeChange = (value: string) => {
        setData((previous) => ({
            ...previous,
            jenis_surat_id: value,
            dokumen: {},
        }));
        clearErrors();
    };

    const handleDocumentChange = (index: number, file: File | null) => {
        setData('dokumen', {
            ...data.dokumen,
            [index]: file,
        });
        clearErrors(`dokumen.${index}` as keyof ManualRequestForm);
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        // When the officer leaves the prefilled time untouched, let the server
        // use the save time so a form left open does not backdate the request.
        transform((formData) => ({
            ...formData,
            diterima_at: formData.diterima_at === defaultDiterimaAt ? '' : formData.diterima_at,
            dokumen: Object.fromEntries(Object.entries(formData.dokumen).filter(([, file]) => file instanceof File)),
        }));

        post(route('permohonan.store'), { forceFormData: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Input permohonan manual" />

            <div className="mx-auto flex w-full max-w-6xl min-w-0 flex-1 flex-col gap-8 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Input permohonan manual"
                    description={
                        actorVillageName
                            ? `Catat permohonan warga ${actorVillageName} yang datang langsung ke kantor desa.`
                            : 'Catat permohonan warga yang datang langsung ke kantor desa. Data akan masuk ke daftar permohonan dengan sumber Manual.'
                    }
                />

                {letterTypes.length === 0 ? (
                    <Card className="p-6">
                        <p className="text-foreground font-medium">Belum ada jenis surat yang aktif.</p>
                        <p className="text-muted-foreground mt-1 text-sm leading-relaxed">
                            Pastikan admin sudah mengaktifkan jenis surat sebelum mencatat permohonan manual.
                        </p>
                        <Button asChild variant="outline" className="mt-5">
                            <Link href={route('permohonan.index')}>Kembali ke daftar permohonan</Link>
                        </Button>
                    </Card>
                ) : (
                    <form onSubmit={submit}>
                        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                            <div className="space-y-6">
                                <Card>
                                    <CardHeader>
                                        <CardTitle>Data pemohon</CardTitle>
                                        <CardDescription>Isi sesuai KTP dan data kontak yang diberikan warga.</CardDescription>
                                    </CardHeader>

                                    <CardContent className="grid gap-6 sm:grid-cols-2">
                                        {canSelectVillage && villages.length > 0 && (
                                            <div className="grid gap-2 sm:col-span-2">
                                                <Label htmlFor="desa_id">Desa tujuan</Label>
                                                <Select
                                                    value={data.desa_id || undefined}
                                                    onValueChange={(value) => setData('desa_id', value)}
                                                    disabled={processing}
                                                >
                                                    <SelectTrigger
                                                        id="desa_id"
                                                        aria-invalid={errors.desa_id ? true : undefined}
                                                        aria-required="true"
                                                    >
                                                        <SelectValue placeholder="Pilih desa tujuan permohonan" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {villages.map((village) => (
                                                            <SelectItem key={village.id} value={String(village.id)}>
                                                                {village.kecamatan ? `${village.nama} — ${village.kecamatan}` : village.nama}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                                <InputError message={errors.desa_id} />
                                            </div>
                                        )}

                                        <div className="grid gap-2 sm:col-span-2">
                                            <Label htmlFor="nama_pemohon">Nama lengkap</Label>
                                            <Input
                                                id="nama_pemohon"
                                                value={data.nama_pemohon}
                                                onChange={(event) => setData('nama_pemohon', event.target.value)}
                                                disabled={processing}
                                                required
                                                maxLength={255}
                                                autoComplete="name"
                                                aria-invalid={errors.nama_pemohon ? true : undefined}
                                                placeholder="Nama sesuai KTP"
                                            />
                                            <InputError message={errors.nama_pemohon} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="nik_pemohon">NIK</Label>
                                            <Input
                                                id="nik_pemohon"
                                                value={data.nik_pemohon}
                                                onChange={(event) => setData('nik_pemohon', event.target.value.replace(/\D/g, '').slice(0, 16))}
                                                disabled={processing}
                                                required
                                                inputMode="numeric"
                                                maxLength={16}
                                                autoComplete="off"
                                                aria-invalid={errors.nik_pemohon ? true : undefined}
                                                placeholder="16 digit sesuai KTP"
                                            />
                                            <p className="text-muted-foreground text-sm">NIK terdiri dari 16 digit angka.</p>
                                            <InputError message={errors.nik_pemohon} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="no_hp_pemohon">Nomor HP</Label>
                                            <Input
                                                id="no_hp_pemohon"
                                                type="tel"
                                                value={data.no_hp_pemohon}
                                                onChange={(event) => setData('no_hp_pemohon', event.target.value)}
                                                disabled={processing}
                                                required
                                                maxLength={20}
                                                autoComplete="tel"
                                                aria-invalid={errors.no_hp_pemohon ? true : undefined}
                                                placeholder="Contoh 0812xxxxxxx"
                                            />
                                            <p className="text-muted-foreground text-sm">Nomor yang bisa dihubungi terkait permohonan ini.</p>
                                            <InputError message={errors.no_hp_pemohon} />
                                        </div>
                                    </CardContent>
                                </Card>

                                <Card>
                                    <CardHeader>
                                        <CardTitle>Detail permohonan</CardTitle>
                                        <CardDescription>Jenis layanan dan waktu saat berkas diterima di kantor desa.</CardDescription>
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
                                                <div className="bg-primary-soft/60 text-secondary-foreground mt-1 flex items-start gap-2.5 rounded-md p-3 text-sm leading-relaxed">
                                                    <Clock3 className="text-accent-ink mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                                    <span>
                                                        Batas waktu layanan{' '}
                                                        <strong className="font-semibold">{selectedLetterType.sla_jam} jam</strong> sejak permohonan
                                                        diterima.
                                                    </span>
                                                </div>
                                            )}
                                            <InputError message={errors.jenis_surat_id} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="diterima_at">Waktu diterima</Label>
                                            <Input
                                                id="diterima_at"
                                                type="datetime-local"
                                                value={data.diterima_at}
                                                onChange={(event) => setData('diterima_at', event.target.value)}
                                                disabled={processing}
                                                aria-invalid={errors.diterima_at ? true : undefined}
                                            />
                                            <p className="text-muted-foreground text-sm leading-relaxed">
                                                Waktu dalam WIB. Kosongkan untuk memakai waktu saat permohonan disimpan.
                                            </p>
                                            <InputError message={errors.diterima_at} />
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
                                </Card>

                                <DocumentUploadSection
                                    requirements={selectedLetterType?.dokumen_persyaratan}
                                    files={data.dokumen}
                                    onChangeFile={handleDocumentChange}
                                    errors={errorMap}
                                    required={false}
                                    disabled={processing}
                                />

                                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                    <Button asChild variant="outline" className="w-full sm:w-auto">
                                        <Link href={route('permohonan.index')}>Batal</Link>
                                    </Button>
                                    <Button type="submit" disabled={processing} className="w-full sm:w-auto">
                                        {processing ? (
                                            <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                                        ) : (
                                            <Save className="size-4" aria-hidden="true" />
                                        )}
                                        Simpan permohonan
                                    </Button>
                                </div>
                            </div>

                            <aside className="flex flex-col gap-4">
                                <Card>
                                    <CardHeader>
                                        <CardTitle>Tautan akun warga</CardTitle>
                                        <CardDescription>Dibuat otomatis saat NIK cocok dengan akun warga.</CardDescription>
                                    </CardHeader>
                                    <CardContent>
                                        <div className="bg-primary-soft/60 flex items-start gap-3 rounded-md p-4">
                                            <Link2 className="text-accent-ink mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                            <p className="text-secondary-foreground text-sm leading-relaxed">
                                                Jika NIK yang diisi cocok dengan akun warga, permohonan langsung terhubung ke akun tersebut sehingga
                                                warga bisa memantau statusnya dari halaman permohonan saya.
                                            </p>
                                        </div>
                                    </CardContent>
                                </Card>

                                <div className="border-border bg-muted/40 rounded-lg border p-5">
                                    <div className="flex items-start gap-3">
                                        <FilePlus2 className="text-muted-foreground mt-0.5 size-4 shrink-0" aria-hidden="true" />
                                        <div className="space-y-1.5">
                                            <p className="text-sm font-medium">Tercatat sebagai input manual</p>
                                            <p className="text-muted-foreground text-sm leading-relaxed">
                                                Permohonan langsung berstatus Diterima dan muncul di daftar bersama permohonan warga lain.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
