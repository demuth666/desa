import InputError from '@/components/input-error';
import { type RequestDocumentItem } from '@/components/request-documents-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatFileSize } from '@/lib/format';
import { cn } from '@/lib/utils';
import { Link, useForm } from '@inertiajs/react';
import { AlertCircle, LoaderCircle, Send, Upload, UserPen, X } from 'lucide-react';
import { type FormEventHandler } from 'react';

interface RevisionResubmitCardProps {
    requestId: number;
    revisionNote: string | null;
    documents: RequestDocumentItem[];
}

interface ResubmitFormData {
    pesan: string;
    dokumen_revisi: Record<string, File | null>;
    [key: string]: string | Record<string, File | null>;
}

const ACCEPTED_MIME_TYPES = '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png';

export function RevisionResubmitCard({ requestId, revisionNote, documents }: RevisionResubmitCardProps) {
    const { data, setData, post, processing, errors, clearErrors, transform } = useForm<ResubmitFormData>({
        pesan: '',
        dokumen_revisi: {},
    });

    const errorMap = errors as Record<string, string | undefined>;

    const handleFileChange = (docId: number, file: File | null) => {
        setData('dokumen_revisi', {
            ...data.dokumen_revisi,
            [docId]: file,
        });
        clearErrors(`dokumen_revisi.${docId}` as keyof ResubmitFormData);
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        transform((formData) => ({
            pesan: formData.pesan,
            dokumen_revisi: Object.fromEntries(Object.entries(formData.dokumen_revisi).filter(([, file]) => file instanceof File)),
        }));

        post(route('permohonan-saya.resubmit', requestId), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <Card className="border-perlu-revisi-dot/50">
            <CardHeader>
                <div className="flex items-start gap-3">
                    <AlertCircle className="text-perlu-revisi-fg mt-0.5 size-5 shrink-0" aria-hidden="true" />
                    <div className="space-y-1">
                        <CardTitle>Perlu revisi data atau dokumen</CardTitle>
                        <CardDescription>
                            Periksa catatan petugas di bawah ini. Jika ada kesalahan nama, NIK, atau pas foto dari profil, perbaiki di halaman Profil
                            terlebih dahulu sebelum mengirim ulang.
                        </CardDescription>
                    </div>
                </div>
            </CardHeader>
            <CardContent className="space-y-6">
                {revisionNote && (
                    <div className="border-perlu-revisi-dot/30 bg-perlu-revisi-bg/50 rounded-md border p-4">
                        <p className="text-perlu-revisi-fg text-xs font-semibold">Catatan dari petugas</p>
                        <p className="text-foreground mt-1 text-sm leading-relaxed whitespace-pre-line">{revisionNote}</p>
                    </div>
                )}

                <div className="border-border bg-muted/40 flex flex-col gap-3 rounded-md border p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-0.5">
                        <p className="text-sm font-medium">Kesalahan pada data diri atau berkas profil?</p>
                        <p className="text-muted-foreground text-xs leading-relaxed">
                            Ubah nama, NIK, alamat, KTP, atau pas foto 3x4 melalui Profil. Perubahan profil otomatis disinkronkan saat Anda mengirim ulang.
                        </p>
                    </div>
                    <Button asChild variant="outline" size="sm" className="shrink-0 bg-card">
                        <Link href={route('profile.edit')}>
                            <UserPen className="size-4" aria-hidden="true" />
                            Perbaiki di Profil
                        </Link>
                    </Button>
                </div>

                <form onSubmit={submit} className="space-y-5">
                    {documents.length > 0 && (
                        <div className="space-y-3">
                            <Label>Ganti dokumen lampiran (opsional bila hanya memperbaiki profil)</Label>
                            <div className="space-y-2.5">
                                {documents.map((doc) => {
                                    const selectedFile = data.dokumen_revisi[doc.id] ?? null;
                                    const fieldError = errorMap[`dokumen_revisi.${doc.id}`];
                                    const inputId = `revisi-doc-${doc.id}`;

                                    return (
                                        <div key={doc.id} className="space-y-1">
                                            <div
                                                className={cn(
                                                    'border-border flex flex-col gap-3 rounded-md border p-3.5 sm:flex-row sm:items-center sm:justify-between',
                                                    doc.perlu_revisi && 'border-perlu-revisi-dot/50 bg-perlu-revisi-bg/30',
                                                    fieldError && 'border-destructive/60',
                                                )}
                                            >
                                                <div className="min-w-0 space-y-1">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="text-sm font-medium">{doc.nama_dokumen}</span>
                                                        {doc.perlu_revisi && (
                                                            <span className="bg-perlu-revisi-bg text-perlu-revisi-fg rounded-full px-2 py-0.5 text-[11px] font-medium">
                                                                Diminta revisi
                                                            </span>
                                                        )}
                                                    </div>
                                                    {selectedFile ? (
                                                        <p className="text-primary text-xs font-medium">
                                                            Pengganti: {selectedFile.name} ({formatFileSize(selectedFile.size)})
                                                        </p>
                                                    ) : (
                                                        <p className="text-muted-foreground truncate text-xs">Saat ini: {doc.nama_file}</p>
                                                    )}
                                                </div>

                                                <div className="flex shrink-0 items-center gap-2">
                                                    <input
                                                        id={inputId}
                                                        type="file"
                                                        accept={ACCEPTED_MIME_TYPES}
                                                        disabled={processing}
                                                        className="sr-only"
                                                        onChange={(event) => {
                                                            const file = event.target.files?.[0] ?? null;
                                                            handleFileChange(doc.id, file);
                                                            event.target.value = '';
                                                        }}
                                                    />
                                                    <Button
                                                        asChild
                                                        type="button"
                                                        variant={selectedFile || doc.perlu_revisi ? 'secondary' : 'outline'}
                                                        size="sm"
                                                        className="h-9"
                                                    >
                                                        <label htmlFor={inputId} className="cursor-pointer">
                                                            <Upload className="size-3.5" aria-hidden="true" />
                                                            {selectedFile ? 'Ganti lagi' : 'Unggah pengganti'}
                                                        </label>
                                                    </Button>
                                                    {selectedFile && (
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            onClick={() => handleFileChange(doc.id, null)}
                                                            disabled={processing}
                                                            className="h-9 w-9"
                                                            aria-label={`Batal ganti ${doc.nama_dokumen}`}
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
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="pesan-revisi">Keterangan perbaikan untuk petugas (opsional)</Label>
                        <Textarea
                            id="pesan-revisi"
                            value={data.pesan}
                            onChange={(event) => setData('pesan', event.target.value)}
                            disabled={processing}
                            maxLength={1000}
                            placeholder="Contoh: Nama pada profil dan pas foto 3x4 sudah diperbaiki serta KTP baru sudah diunggah."
                        />
                        <InputError message={errors.pesan} />
                    </div>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={processing}>
                            {processing ? <LoaderCircle className="size-4 animate-spin" aria-hidden="true" /> : <Send className="size-4" aria-hidden="true" />}
                            Kirim ulang revisi
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
