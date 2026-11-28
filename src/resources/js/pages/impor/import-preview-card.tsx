import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatInteger } from '@/lib/format';
import { router } from '@inertiajs/react';
import { CircleAlert, LoaderCircle, RefreshCw, Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { ImportRowsTable } from './import-rows-table';
import { SummaryStat } from './import-summary';
import { type ImportPreview } from './types';

interface ImportPreviewCardProps {
    preview: ImportPreview;
    onChangeFile: () => void;
}

export function ImportPreviewCard({ preview, onChangeFile }: ImportPreviewCardProps) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const submitting = useRef(false);
    const skipped = preview.invalid + preview.duplicate;

    const confirmImport = () => {
        if (submitting.current) {
            return;
        }

        submitting.current = true;
        setConfirming(true);

        router.post(
            route('impor.store'),
            {},
            {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
                onFinish: () => {
                    submitting.current = false;
                    setConfirming(false);
                },
            },
        );
    };

    return (
        <>
            <Card>
                <CardHeader>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div className="min-w-0">
                            <CardTitle>Pratinjau impor</CardTitle>
                            <CardDescription>
                                {preview.file_name ?? 'Berkas CSV'} · {formatInteger(preview.total)} baris data
                            </CardDescription>
                        </div>
                        <Button type="button" variant="outline" size="sm" onClick={onChangeFile}>
                            <RefreshCw className="size-4" aria-hidden="true" />
                            Ganti berkas
                        </Button>
                    </div>
                </CardHeader>

                <CardContent className="space-y-5">
                    <div className="grid gap-3 sm:grid-cols-3">
                        <SummaryStat
                            label="Siap diimpor"
                            value={preview.valid}
                            meta={preview.valid === 0 ? 'Tidak ada baris yang lolos' : 'Akan disimpan saat dikonfirmasi'}
                            tone="valid"
                        />
                        <SummaryStat
                            label="Perlu diperbaiki"
                            value={preview.invalid}
                            meta={preview.invalid === 0 ? 'Semua baris terbaca' : 'Tidak akan disimpan'}
                            tone="invalid"
                        />
                        <SummaryStat
                            label="Duplikat"
                            value={preview.duplicate}
                            meta={preview.duplicate === 0 ? 'Tidak ada data ganda' : 'Dilewati agar data tidak ganda'}
                            tone="duplicate"
                        />
                    </div>

                    {preview.valid === 0 && (
                        <Alert className="border-hampir-terlambat-dot/30 bg-hampir-terlambat-bg text-hampir-terlambat-fg [&>svg]:text-hampir-terlambat-fg">
                            <CircleAlert className="size-4" aria-hidden="true" />
                            <AlertTitle className="font-semibold">Belum ada baris yang bisa diimpor</AlertTitle>
                            <AlertDescription>
                                Perbaiki baris yang ditandai, atau unggah berkas lain. Laporan baris bermasalah bisa diunduh setelah impor.
                            </AlertDescription>
                        </Alert>
                    )}

                    <ImportRowsTable rows={preview.rows} />

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={onChangeFile}>
                            Ganti berkas
                        </Button>
                        <Button type="button" onClick={() => setDialogOpen(true)} disabled={preview.valid === 0}>
                            <Upload className="size-4" aria-hidden="true" />
                            {preview.valid === 0 ? 'Belum ada baris valid' : `Impor ${formatInteger(preview.valid)} baris valid`}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Dialog open={dialogOpen} onOpenChange={(open) => !confirming && setDialogOpen(open)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Impor {formatInteger(preview.valid)} permohonan?</DialogTitle>
                        <DialogDescription>
                            Hanya {formatInteger(preview.valid)} baris valid yang disimpan dengan sumber Impor.
                            {skipped > 0
                                ? ` ${formatInteger(skipped)} baris lain tidak akan masuk dan bisa diunduh sebagai laporan.`
                                : ' Semua baris pada berkas ini akan masuk.'}
                        </DialogDescription>
                    </DialogHeader>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setDialogOpen(false)} disabled={confirming}>
                            Batal
                        </Button>
                        <Button type="button" onClick={confirmImport} disabled={confirming}>
                            {confirming ? (
                                <LoaderCircle className="size-4 animate-spin" aria-hidden="true" />
                            ) : (
                                <Upload className="size-4" aria-hidden="true" />
                            )}
                            {confirming ? 'Mengimpor...' : 'Ya, impor sekarang'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
