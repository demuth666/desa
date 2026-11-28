import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatInteger } from '@/lib/format';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { CircleAlert, Download, FileSearch, FileSpreadsheet, LoaderCircle, X } from 'lucide-react';
import { useEffect, useRef, useState, type FormEventHandler } from 'react';
import { ImportGuide } from './import-guide';
import { ImportPreviewCard } from './import-preview-card';
import { ImportResultCard } from './import-result-card';
import { ImportStepper } from './import-stepper';
import { type ImportPreview, type ImportResult, type LetterTypeCode } from './types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Impor CSV', href: '/impor' }];

interface ImportForm {
    file: File | null;
    [key: string]: File | null;
}

interface ImporIndexProps {
    preview: ImportPreview | null;
    result: ImportResult | null;
    fileError: string | null;
    letterTypes: LetterTypeCode[];
    maxRows: number;
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`;
}

export default function ImporIndex({ preview, result, fileError, letterTypes, maxRows }: ImporIndexProps) {
    const { flash } = usePage<SharedData>().props;
    const [showUpload, setShowUpload] = useState(preview === null);
    const fileInput = useRef<HTMLInputElement>(null);
    const form = useForm<ImportForm>({ file: null });

    useEffect(() => {
        if (preview !== null) {
            setShowUpload(false);
        }
    }, [preview]);

    const currentStep = result !== null ? 4 : preview !== null && !showUpload ? 3 : form.data.file !== null ? 2 : 1;
    const uploadVisible = result === null && (preview === null || showUpload);
    const previewVisible = result === null && preview !== null && !showUpload;
    const fullWidth = previewVisible || result !== null;

    const submitPreview: FormEventHandler = (event) => {
        event.preventDefault();

        if (form.data.file === null) {
            return;
        }

        form.post(route('impor.preview'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setShowUpload(false);

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    const clearFile = () => {
        form.setData('file', null);
        form.clearErrors('file');

        if (fileInput.current) {
            fileInput.current.value = '';
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Impor CSV" />

            <div className="mx-auto flex w-full max-w-6xl min-w-0 flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                <PageHeader
                    title="Impor CSV"
                    description="Masukkan data permohonan historis dari berkas CSV. Setiap baris diperiksa dulu, lalu hanya baris valid yang disimpan."
                    actions={
                        <Button asChild variant="outline" className="w-full sm:w-auto">
                            <a href={route('impor.template')}>
                                <Download className="size-4" aria-hidden="true" />
                                Unduh templat
                            </a>
                        </Button>
                    }
                />
                <ImportStepper current={currentStep} />
                {flash.error && (
                    <Alert className="border-terlambat-dot/30 bg-terlambat-bg text-terlambat-fg [&>svg]:text-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Impor belum bisa dijalankan</AlertTitle>
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}
                {fileError && (
                    <Alert className="border-terlambat-dot/30 bg-terlambat-bg text-terlambat-fg [&>svg]:text-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Berkas belum bisa diperiksa</AlertTitle>
                        <AlertDescription>{fileError}</AlertDescription>
                    </Alert>
                )}
                <div className={cn('grid gap-6', !fullWidth && 'lg:grid-cols-[minmax(0,1fr)_21rem]')}>
                    <div className="flex min-w-0 flex-col gap-6">
                        {result !== null ? (
                            <ImportResultCard result={result} />
                        ) : previewVisible && preview !== null ? (
                            <ImportPreviewCard preview={preview} onChangeFile={() => setShowUpload(true)} />
                        ) : null}

                        {uploadVisible && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Unggah berkas CSV</CardTitle>
                                    <CardDescription>
                                        Gunakan templat agar kolom sesuai. Berkas yang diunggah belum disimpan sampai Anda mengonfirmasi impor.
                                    </CardDescription>
                                </CardHeader>

                                <CardContent className="space-y-5">
                                    <form onSubmit={submitPreview} className="space-y-4">
                                        <label
                                            htmlFor="import-file"
                                            className={cn(
                                                'border-border bg-background/60 hover:bg-muted/40 focus-within:border-ring focus-within:ring-ring/20 flex cursor-pointer flex-col items-center gap-3 rounded-lg border border-dashed px-6 py-10 text-center transition-[border-color,background-color,box-shadow] duration-150 focus-within:ring-[3px]',
                                                form.errors.file && 'border-destructive/60',
                                            )}
                                        >
                                            <span className="bg-primary-soft text-primary flex size-12 items-center justify-center rounded-full">
                                                <FileSpreadsheet className="size-6" aria-hidden="true" />
                                            </span>

                                            {form.data.file !== null ? (
                                                <span className="space-y-1">
                                                    <span className="block font-medium">{form.data.file.name}</span>
                                                    <span className="text-muted-foreground block text-sm">
                                                        {formatFileSize(form.data.file.size)} · Klik untuk mengganti berkas
                                                    </span>
                                                </span>
                                            ) : (
                                                <span className="space-y-1">
                                                    <span className="block font-medium">Pilih berkas CSV</span>
                                                    <span className="text-muted-foreground block text-sm">
                                                        Maksimal 2 MB · {formatInteger(maxRows)} baris data
                                                    </span>
                                                </span>
                                            )}

                                            <Input
                                                ref={fileInput}
                                                id="import-file"
                                                type="file"
                                                accept=".csv,text/csv"
                                                className="sr-only"
                                                disabled={form.processing}
                                                onChange={(event) => {
                                                    form.setData('file', event.target.files?.[0] ?? null);
                                                    form.clearErrors('file');
                                                }}
                                            />
                                        </label>

                                        {form.data.file !== null && (
                                            <Button type="button" variant="ghost" size="sm" onClick={clearFile} disabled={form.processing}>
                                                <X className="size-4" aria-hidden="true" />
                                                Hapus pilihan
                                            </Button>
                                        )}

                                        <InputError message={form.errors.file} />

                                        <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                                            {preview !== null && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() => setShowUpload(false)}
                                                    disabled={form.processing}
                                                >
                                                    Kembali ke pratinjau
                                                </Button>
                                            )}
                                            <Button type="submit" disabled={form.processing || form.data.file === null}>
                                                {form.processing ? (
                                                    <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                                                ) : (
                                                    <FileSearch className="size-4" aria-hidden="true" />
                                                )}
                                                {form.processing ? 'Memeriksa berkas...' : 'Pratinjau berkas'}
                                            </Button>
                                        </div>
                                    </form>

                                    <div className="border-border text-muted-foreground space-y-1 border-t pt-4 text-xs leading-relaxed">
                                        <p>Data yang lolos akan dicatat dengan sumber Impor. Waktu dibaca sebagai WIB.</p>
                                        <p>NIK ditampilkan tersamar di pratinjau. NIK lengkap hanya ada di laporan unduhan.</p>
                                    </div>
                                </CardContent>
                            </Card>
                        )}
                    </div>

                    {!fullWidth && (
                        <aside className="min-w-0">
                            <ImportGuide letterTypes={letterTypes} maxRows={maxRows} />
                        </aside>
                    )}
                </div>{' '}
            </div>
        </AppLayout>
    );
}
