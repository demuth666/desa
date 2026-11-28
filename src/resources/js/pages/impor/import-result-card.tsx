import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { formatInteger } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { CircleAlert, CircleCheck, Download, FilePlus2 } from 'lucide-react';
import { ImportRowsTable } from './import-rows-table';
import { SummaryStat } from './import-summary';
import { type ImportResult } from './types';

interface ImportResultCardProps {
    result: ImportResult;
}

export function ImportResultCard({ result }: ImportResultCardProps) {
    const hasImportedRows = result.imported > 0;
    const truncated = result.failed_rows_total > result.failed_rows.length;

    return (
        <Card>
            <CardHeader>
                <CardTitle>Hasil impor</CardTitle>
                <CardDescription>
                    {formatInteger(result.total)} baris diperiksa.{' '}
                    {result.failed_rows_total > 0 ? 'Rincian baris yang tidak masuk ada di bawah.' : 'Tidak ada baris bermasalah pada berkas ini.'}
                </CardDescription>
            </CardHeader>

            <CardContent className="space-y-5">
                {hasImportedRows ? (
                    <Alert className="border-selesai-dot/30 bg-selesai-bg text-selesai-fg">
                        <CircleCheck className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Impor selesai</AlertTitle>
                        <AlertDescription>
                            {formatInteger(result.imported)} permohonan berhasil ditambahkan dengan sumber Impor.
                            {result.failed > 0 || result.skipped > 0
                                ? ' Baris lain tidak masuk dan bisa diperiksa lewat laporan di bawah.'
                                : ' Seluruh baris pada berkas berhasil masuk.'}
                        </AlertDescription>
                    </Alert>
                ) : (
                    <Alert className="border-hampir-terlambat-dot/30 bg-hampir-terlambat-bg text-hampir-terlambat-fg [&>svg]:text-hampir-terlambat-fg">
                        <CircleAlert className="size-4" aria-hidden="true" />
                        <AlertTitle className="font-semibold">Tidak ada permohonan baru</AlertTitle>
                        <AlertDescription>
                            Semua baris dilewati karena duplikat atau perlu diperbaiki. Periksa rincian dan laporan di bawah sebelum mengunggah ulang.
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-3 sm:grid-cols-3">
                    <SummaryStat
                        label="Berhasil"
                        value={result.imported}
                        meta={result.imported === 0 ? 'Tidak ada baris baru' : 'Tersimpan dengan sumber Impor'}
                        tone="valid"
                    />
                    <SummaryStat
                        label="Dilewati"
                        value={result.skipped}
                        meta={result.skipped === 0 ? 'Tidak ada duplikat' : 'Duplikat, tidak ditambahkan'}
                        tone="duplicate"
                    />
                    <SummaryStat
                        label="Gagal"
                        value={result.failed}
                        meta={result.failed === 0 ? 'Tidak ada baris gagal' : 'Perlu diperbaiki di berkas'}
                        tone="invalid"
                    />
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                    {result.failure_report_url && (
                        <Button asChild variant="outline">
                            <a href={result.failure_report_url}>
                                <Download className="size-4" aria-hidden="true" />
                                Unduh laporan gagal
                            </a>
                        </Button>
                    )}
                    <Button asChild>
                        <Link href={route('impor.index')}>
                            <FilePlus2 className="size-4" aria-hidden="true" />
                            Impor berkas lain
                        </Link>
                    </Button>
                </div>

                {result.failed_rows.length > 0 && (
                    <section aria-labelledby="import-failed-title" className="border-border space-y-3 border-t pt-5">
                        <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                            <h3 id="import-failed-title" className="text-lg leading-snug font-semibold">
                                Baris yang tidak masuk
                            </h3>
                            <p className="text-muted-foreground text-sm">
                                <span className="text-foreground font-medium tabular-nums">{formatInteger(result.failed_rows_total)}</span> baris
                            </p>
                        </div>

                        <ImportRowsTable rows={result.failed_rows} />

                        {truncated && (
                            <p className="text-muted-foreground text-xs leading-relaxed">
                                Menampilkan {formatInteger(result.failed_rows.length)} dari {formatInteger(result.failed_rows_total)} baris. Unduh
                                laporan gagal untuk daftar lengkap.
                            </p>
                        )}
                    </section>
                )}
            </CardContent>
        </Card>
    );
}
