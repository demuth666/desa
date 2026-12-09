import { type BreadcrumbItem, type ProfileDocumentItem, type SelectOption, type SharedData } from '@/types';
import { Transition } from '@headlessui/react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { CircleCheck, Download, ExternalLink, FileText, Image as ImageIcon, LoaderCircle, Upload, X } from 'lucide-react';
import { type FormEventHandler } from 'react';

import DeleteUser from '@/components/delete-user';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { formatFileSize } from '@/lib/format';
import { cn } from '@/lib/utils';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Pengaturan profil',
        href: '/settings/profile',
    },
];

interface ProfilePageData {
    name: string;
    email: string;
    role: string;
    role_label: string;
    bidang_label: string | null;
    desa_nama?: string | null;
    nik: string;
    no_hp: string;
    alamat: string;
    npwp: string;
    pendidikan_terakhir: string;
    documents: ProfileDocumentItem[];
}

interface ProfilePageProps {
    mustVerifyEmail: boolean;
    status?: string;
    profile: ProfilePageData;
    educationLevels: SelectOption[];
}

interface ProfileFormData {
    _method: 'patch';
    name: string;
    email: string;
    nik: string;
    no_hp: string;
    alamat: string;
    npwp: string;
    pendidikan_terakhir: string;
    foto_ktp: File | null;
    pas_foto_biru: File | null;
    pas_foto_merah: File | null;
    foto_npwp: File | null;
    dokumen_pendidikan: File | null;
    [key: string]: string | File | null;
}

export default function Profile({ mustVerifyEmail, status, profile, educationLevels }: ProfilePageProps) {
    const { auth, flash } = usePage<SharedData>().props;
    const isWarga = profile.role === 'warga';

    const { data, setData, post, errors, processing, recentlySuccessful, clearErrors, transform } = useForm<ProfileFormData>({
        _method: 'patch',
        name: profile.name,
        email: profile.email,
        nik: profile.nik,
        no_hp: profile.no_hp,
        alamat: profile.alamat,
        npwp: profile.npwp,
        pendidikan_terakhir: profile.pendidikan_terakhir,
        foto_ktp: null,
        pas_foto_biru: null,
        pas_foto_merah: null,
        foto_npwp: null,
        dokumen_pendidikan: null,
    });

    const errorMap = errors as Record<string, string | undefined>;

    const handleFileChange = (key: string, file: File | null) => {
        setData(key as keyof ProfileFormData, file);
        clearErrors(key as keyof ProfileFormData);
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        transform((formData) => {
            const payload: Record<string, unknown> = {
                _method: 'patch',
                name: formData.name,
                email: formData.email,
                nik: formData.nik,
                no_hp: formData.no_hp,
                alamat: formData.alamat,
                npwp: formData.npwp,
                pendidikan_terakhir: formData.pendidikan_terakhir,
            };

            for (const doc of profile.documents) {
                const file = formData[doc.key];
                if (file instanceof File) {
                    payload[doc.key] = file;
                }
            }

            return payload;
        });

        post(route('profile.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setData((prev) => ({
                    ...prev,
                    foto_ktp: null,
                    pas_foto_biru: null,
                    pas_foto_merah: null,
                    foto_npwp: null,
                    dokumen_pendidikan: null,
                }));
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan profil" />

            <SettingsLayout>
                <div className="space-y-8">
                    {flash.success && (
                        <Alert className="border-selesai-dot/30 bg-selesai-bg text-selesai-fg">
                            <CircleCheck className="size-4" aria-hidden="true" />
                            <AlertTitle className="font-semibold">Tersimpan</AlertTitle>
                            <AlertDescription>{flash.success}</AlertDescription>
                        </Alert>
                    )}

                    <HeadingSmall
                        title="Informasi profil & identitas"
                        description="Data diri di sini otomatis terisi saat Anda mengajukan permohonan surat. Bila ada kesalahan nama atau angka, perbaiki dari halaman ini."
                    />

                    {(profile.desa_nama || profile.bidang_label) && (
                        <div className="border-border bg-muted/40 flex flex-wrap items-center gap-x-6 gap-y-2 rounded-lg border px-4 py-3 text-sm">
                            {profile.desa_nama && (
                                <div>
                                    <span className="text-muted-foreground">Desa: </span>
                                    <span className="text-foreground font-medium">{profile.desa_nama}</span>
                                </div>
                            )}
                            <div>
                                <span className="text-muted-foreground">Peran: </span>
                                <span className="text-foreground font-medium">{profile.role_label}</span>
                            </div>
                            {profile.bidang_label && (
                                <div>
                                    <span className="text-muted-foreground">Bidang: </span>
                                    <span className="text-foreground font-medium">{profile.bidang_label}</span>
                                </div>
                            )}
                        </div>
                    )}

                    <form onSubmit={submit} className="space-y-8">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="name">Nama lengkap</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(event) => setData('name', event.target.value)}
                                    required
                                    disabled={processing}
                                    autoComplete="name"
                                    aria-invalid={errors.name ? true : undefined}
                                    placeholder="Nama lengkap sesuai KTP"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="email">Alamat email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(event) => setData('email', event.target.value)}
                                    required
                                    disabled={processing}
                                    autoComplete="username"
                                    aria-invalid={errors.email ? true : undefined}
                                    placeholder="Alamat email"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="nik">
                                    NIK {!isWarga && <span className="text-muted-foreground font-normal">(opsional)</span>}
                                </Label>
                                <Input
                                    id="nik"
                                    value={data.nik}
                                    onChange={(event) => setData('nik', event.target.value.replace(/\D/g, '').slice(0, 16))}
                                    required={isWarga}
                                    disabled={processing}
                                    inputMode="numeric"
                                    maxLength={16}
                                    className="tabular-nums"
                                    aria-invalid={errors.nik ? true : undefined}
                                    placeholder="16 digit sesuai KTP"
                                />
                                <InputError message={errors.nik} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="no_hp">
                                    Nomor HP {!isWarga && <span className="text-muted-foreground font-normal">(opsional)</span>}
                                </Label>
                                <Input
                                    id="no_hp"
                                    type="tel"
                                    value={data.no_hp}
                                    onChange={(event) => setData('no_hp', event.target.value)}
                                    required={isWarga}
                                    disabled={processing}
                                    maxLength={20}
                                    className="tabular-nums"
                                    aria-invalid={errors.no_hp ? true : undefined}
                                    placeholder="08xxxxxxxxxx"
                                />
                                <InputError message={errors.no_hp} />
                            </div>

                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="alamat">Alamat lengkap</Label>
                                <Input
                                    id="alamat"
                                    value={data.alamat}
                                    onChange={(event) => setData('alamat', event.target.value)}
                                    disabled={processing}
                                    maxLength={255}
                                    autoComplete="street-address"
                                    aria-invalid={errors.alamat ? true : undefined}
                                    placeholder="Dusun, RT/RW, Desa"
                                />
                                <InputError message={errors.alamat} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="npwp">
                                    Nomor NPWP <span className="text-muted-foreground font-normal">(opsional)</span>
                                </Label>
                                <Input
                                    id="npwp"
                                    value={data.npwp}
                                    onChange={(event) => setData('npwp', event.target.value)}
                                    disabled={processing}
                                    maxLength={30}
                                    className="tabular-nums"
                                    aria-invalid={errors.npwp ? true : undefined}
                                    placeholder="Contoh: 12.345.678.9-012.345"
                                />
                                <InputError message={errors.npwp} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="pendidikan_terakhir">
                                    Pendidikan terakhir <span className="text-muted-foreground font-normal">(opsional)</span>
                                </Label>
                                <Select
                                    value={data.pendidikan_terakhir || '__none__'}
                                    onValueChange={(value) => setData('pendidikan_terakhir', value === '__none__' ? '' : value)}
                                    disabled={processing}
                                >
                                    <SelectTrigger id="pendidikan_terakhir" aria-invalid={errors.pendidikan_terakhir ? true : undefined}>
                                        <SelectValue placeholder="Pilih pendidikan terakhir" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__none__">Belum dipilih</SelectItem>
                                        {educationLevels.map((option) => (
                                            <SelectItem key={option.value} value={option.value}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.pendidikan_terakhir} />
                            </div>
                        </div>

                        {mustVerifyEmail && auth.user.email_verified_at === null && (
                            <div>
                                <p className="text-foreground text-sm">
                                    Alamat email Anda belum diverifikasi.{' '}
                                    <Link
                                        href={route('verification.send')}
                                        method="post"
                                        as="button"
                                        className="text-primary hover:text-primary-hover focus-visible:ring-ring/25 rounded-sm text-sm font-medium underline underline-offset-4 focus-visible:ring-[3px] focus-visible:outline-hidden"
                                    >
                                        Kirim ulang email verifikasi
                                    </Link>
                                </p>

                                {status === 'verification-link-sent' && (
                                    <div className="text-secondary-foreground mt-2 text-sm font-medium">
                                        Tautan verifikasi baru telah dikirim ke alamat email Anda.
                                    </div>
                                )}
                            </div>
                        )}

                        <div className="border-border space-y-4 border-t pt-8">
                            <HeadingSmall
                                title="Berkas dokumen profil"
                                description="Simpan foto KTP, pas foto 3x4 (latar biru dan latar merah), NPWP, serta ijazah pendidikan terakhir agar otomatis terpakai saat mengajukan surat."
                            />

                            <div className="space-y-3">
                                {profile.documents.map((doc) => {
                                    const pendingFile = data[doc.key];
                                    const selectedFile = pendingFile instanceof File ? pendingFile : null;
                                    const fieldError = errorMap[doc.key];
                                    const inputId = `profile-doc-${doc.key}`;

                                    return (
                                        <div key={doc.key} className="space-y-1.5">
                                            <div
                                                className={cn(
                                                    'border-border bg-card flex flex-col gap-4 rounded-[1rem] border p-4 transition-colors duration-150 sm:flex-row sm:items-center sm:justify-between',
                                                    fieldError && 'border-destructive/60',
                                                )}
                                            >
                                                <div className="flex min-w-0 items-start gap-3">
                                                    {doc.uploaded && doc.is_image && doc.view_url ? (
                                                        <img
                                                            src={doc.view_url}
                                                            alt={doc.label}
                                                            className="border-border bg-muted size-12 shrink-0 rounded-md border object-cover"
                                                        />
                                                    ) : (
                                                        <span className="bg-muted text-muted-foreground flex size-12 shrink-0 items-center justify-center rounded-md">
                                                            {doc.key.startsWith('pas_foto') ? (
                                                                <ImageIcon className="size-5" aria-hidden="true" />
                                                            ) : (
                                                                <FileText className="size-5" aria-hidden="true" />
                                                            )}
                                                        </span>
                                                    )}

                                                    <div className="min-w-0 space-y-1">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <label htmlFor={inputId} className="text-foreground text-sm font-medium">
                                                                {doc.label}
                                                            </label>
                                                            <span
                                                                className={cn(
                                                                    'inline-flex h-6 items-center gap-1.5 rounded-full px-2.5 text-xs font-medium',
                                                                    doc.uploaded
                                                                        ? 'bg-selesai-bg text-selesai-fg'
                                                                        : 'bg-diterima-bg text-diterima-fg',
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

                                                        <p className="text-muted-foreground text-xs leading-relaxed">{doc.description}</p>

                                                        {selectedFile && (
                                                            <p className="text-primary text-xs font-medium">
                                                                Berkas baru dipilih: {selectedFile.name} ({formatFileSize(selectedFile.size)})
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>

                                                <div className="flex shrink-0 flex-wrap items-center gap-2">
                                                    {doc.uploaded && doc.view_url && (
                                                        <Button asChild variant="outline" size="sm" className="h-9">
                                                            <a href={doc.view_url} target="_blank" rel="noopener noreferrer">
                                                                <ExternalLink className="size-3.5" aria-hidden="true" />
                                                                Lihat
                                                            </a>
                                                        </Button>
                                                    )}

                                                    {doc.uploaded && doc.download_url && (
                                                        <Button asChild variant="ghost" size="sm" className="h-9">
                                                            <a href={doc.download_url}>
                                                                <Download className="size-3.5" aria-hidden="true" />
                                                                Unduh
                                                            </a>
                                                        </Button>
                                                    )}

                                                    <input
                                                        id={inputId}
                                                        type="file"
                                                        accept={doc.accept}
                                                        disabled={processing}
                                                        className="sr-only"
                                                        onChange={(event) => {
                                                            const file = event.target.files?.[0] ?? null;
                                                            handleFileChange(doc.key, file);
                                                            event.target.value = '';
                                                        }}
                                                    />
                                                    <Button
                                                        asChild
                                                        type="button"
                                                        variant={doc.uploaded ? 'outline' : 'secondary'}
                                                        size="sm"
                                                        className={cn('h-9', processing && 'pointer-events-none opacity-50')}
                                                    >
                                                        <label htmlFor={inputId} className="cursor-pointer">
                                                            <Upload className="size-3.5" aria-hidden="true" />
                                                            {doc.uploaded || selectedFile ? 'Ganti berkas' : 'Unggah'}
                                                        </label>
                                                    </Button>

                                                    {selectedFile && (
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() => handleFileChange(doc.key, null)}
                                                            disabled={processing}
                                                            aria-label={`Batal ganti ${doc.label}`}
                                                            className="text-muted-foreground hover:bg-terlambat-bg hover:text-terlambat-fg h-9 w-9"
                                                        >
                                                            <X className="size-4" aria-hidden="true" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </div>
                                            <InputError message={fieldError} />
                                        </div>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-4">
                            <Button type="submit" disabled={processing}>
                                {processing && <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />}
                                Simpan perubahan
                            </Button>

                            <Transition
                                show={recentlySuccessful}
                                enter="transition ease-in-out"
                                enterFrom="opacity-0"
                                leave="transition ease-in-out"
                                leaveTo="opacity-0"
                            >
                                <p className="text-muted-foreground text-sm">Perubahan profil tersimpan</p>
                            </Transition>
                        </div>
                    </form>
                </div>

                <DeleteUser />
            </SettingsLayout>
        </AppLayout>
    );
}
